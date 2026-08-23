/**
 * ScrollFX Studio — editor bundle entry.
 *
 * Registers the hero block and the sequence-generation panel.
 */
import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import metadata from '../blocks/hero/block.json';
import Edit from './edit';
import './sequence-panel';

registerBlockType(metadata.name, {
	edit: Edit,
	save: () => null,
});
