#!/usr/bin/env python3
"""
Builds a clean, installable WordPress plugin zip from plugins/<slug>/.

Used by both scripts/build-plugin-zip.sh (local) and
.github/workflows/release-plugin-zip.yml (CI) — one implementation, so the
two never drift apart on what "clean" excludes.

Uses Python's stdlib zipfile module rather than the `zip` CLI: this repo's
dev environment doesn't have `zip`/`unzip` installed (no system package
manager access), and GitHub Actions runners always ship python3, so this is
the one approach that works in both places without adding a dependency.
"""
import sys
import zipfile
from pathlib import Path

# Paths that don't belong in a distributable plugin zip — dev/test tooling
# an end user installing the plugin has no use for. Kept as a single source
# of truth here rather than duplicated in the CI workflow.
EXCLUDE_DIR_NAMES = {'tests', '.git', '__pycache__'}
EXCLUDE_FILE_NAMES = {'phpunit.xml.dist', '.DS_Store'}


def read_version(plugin_dir: Path, slug: str) -> str:
	main_file = plugin_dir / f'{slug}.php'
	if not main_file.exists():
		sys.exit(f'error: expected main plugin file not found: {main_file}')
	for line in main_file.read_text(encoding='utf-8').splitlines():
		line = line.strip().lstrip('*').strip()
		if line.startswith('Version:'):
			return line.split(':', 1)[1].strip()
	sys.exit(f'error: no "Version:" header found in {main_file}')


def build_zip(plugin_dir: Path, slug: str, version: str, output_path: Path) -> None:
	output_path.parent.mkdir(parents=True, exist_ok=True)
	with zipfile.ZipFile(output_path, 'w', zipfile.ZIP_DEFLATED) as zf:
		for path in sorted(plugin_dir.rglob('*')):
			if path.is_dir():
				continue
			if any(part in EXCLUDE_DIR_NAMES for part in path.relative_to(plugin_dir).parts):
				continue
			if path.name in EXCLUDE_FILE_NAMES:
				continue
			# Archive paths are rooted at "<slug>/..." — the shape WordPress
			# expects when a zip is uploaded via Plugins → Add New → Upload
			# Plugin (unzipping must produce a single top-level plugin folder).
			arcname = Path(slug) / path.relative_to(plugin_dir)
			zf.write(path, arcname)


def main() -> None:
	if len(sys.argv) != 2:
		sys.exit(f'usage: {sys.argv[0]} <plugin-slug>')

	slug = sys.argv[1]
	repo_root = Path(__file__).resolve().parent.parent
	plugin_dir = repo_root / 'plugins' / slug

	if not plugin_dir.is_dir():
		sys.exit(f'error: no such plugin directory: {plugin_dir}')

	version = read_version(plugin_dir, slug)
	output_path = repo_root / 'dist' / f'{slug}-{version}.zip'

	build_zip(plugin_dir, slug, version, output_path)
	print(output_path)


if __name__ == '__main__':
	main()
