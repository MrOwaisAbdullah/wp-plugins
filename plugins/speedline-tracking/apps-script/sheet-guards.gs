/**
 * SpeedLine Tracking — Google Sheet guards (Phase 3)
 *
 * Companion to the SpeedLine Tracking WordPress plugin. Keeps this sheet's
 * data honest so the plugin's sync layer (class-sync.php) can trust
 * whatever it fetches, without needing to re-validate business rules on
 * the PHP side — the plugin already aborts and preserves its last-good
 * cache on a genuine schema mismatch; these guards exist to stop that
 * mismatch (and other data problems) from happening at the source.
 *
 * Setup — from this Google Sheet: Extensions → Apps Script, paste this
 * whole file in, save, then run each of these once (Run → select the
 * function → Run). The first run of any of them will prompt you to
 * authorize the script — that's expected, approve it.
 *
 *   1. setupProtectedRanges()       — locks the header row; adds a
 *                                      warning-only protection on the
 *                                      china_tracking column (see the notes
 *                                      on that function for why it's
 *                                      warning-only, not a hard lock).
 *   2. setupStatusDropdown()        — adds the pending/china/pakistan
 *                                      dropdown to the status column.
 *   3. createDailyIntegrityTrigger() — schedules the daily integrity
 *                                      email. Safe to re-run — it clears
 *                                      any existing trigger for the same
 *                                      function first, so it never creates
 *                                      duplicates.
 *
 * After that, onEdit(e) below runs automatically on every edit — nothing
 * further to set up for it. Before running any of this, change
 * ADMIN_EMAIL below to a real address.
 */

// ---- Configuration ---------------------------------------------------------

var HEADER_ROW = 1;
var TRACKING_NO_COL = 4; // Column D: China Tracking
var STATUS_COL = 5;      // Column E: Status
var EXPECTED_HEADERS = [ 's_no', 'inbound_date', 'client_name', 'china_tracking', 'status', 'vendors' ];
var VALID_STATUSES = [ 'pending', 'china', 'pakistan' ];
var ADMIN_EMAIL = 'you@example.com'; // Change this before running any setup function.

// ---- onEdit: real-time guards ----------------------------------------------

/**
 * Simple trigger — runs automatically on every edit, no setup needed for
 * this one specifically. Reverts a disallowed edit and shows a toast
 * explaining why, rather than silently discarding it, so whoever made the
 * edit isn't left wondering what happened.
 *
 * Google only populates `e` when this fires from a real edit in the sheet.
 * Running onEdit manually from the script editor's Run button (easy to do
 * by accident, since it sits in the same function picker as the one-time
 * setup functions below) calls it with no arguments at all — the guard
 * below turns that into a silent no-op instead of a TypeError.
 */
function onEdit( e ) {
	if ( ! e || ! e.range ) {
		return;
	}

	// Google's Sheets/Apps Script services can occasionally throw on their
	// own (a protection/permission edge case, a transient service error) —
	// wrapped so any of that surfaces as a toast instead of a raw, unhelpful
	// exception in the execution log with no guidance for the person who
	// was just trying to edit a cell.
	try {
		handleEdit_( e );
	} catch ( err ) {
		SpreadsheetApp.getActive().toast(
			'Something went wrong enforcing the sheet guards for this edit (' + err.message + '). If the cell doesn\'t look right, press Ctrl+Z to undo.',
			'Edit guard error',
			8
		);
	}
}

function handleEdit_( e ) {
	var range = e.range;
	var sheet = range.getSheet();

	if ( range.getRow() === HEADER_ROW ) {
		revertHeaderRow_( range );
		SpreadsheetApp.getActive().toast( 'The header row is locked. If a column genuinely needs to change, update the WordPress plugin\'s expected schema first (class-sync.php) — it will otherwise reject every sync against a changed header.', 'Edit blocked', 8 );
		return;
	}

	if ( range.getColumn() === TRACKING_NO_COL && range.getRow() > HEADER_ROW ) {
		var row = range.getRow();

		// Whether the REST of this row already has data is a more reliable
		// signal than e.oldValue for "did this tracking number already
		// exist" — oldValue is only populated by Apps Script for a plain
		// typed replacement, and comes back undefined for a lot of common
		// edit methods (clearing with Delete then retyping, pasting, etc.).
		// A row with data already in its other columns clearly isn't a
		// blank new row, regardless of what oldValue does or doesn't say
		// about this one cell.
		var restOfRow = sheet.getRange( row, TRACKING_NO_COL + 1, 1, EXPECTED_HEADERS.length - TRACKING_NO_COL ).getValues()[ 0 ];
		var rowHasOtherData = restOfRow.some( function ( value ) { return String( value ).trim() !== ''; } );

		if ( rowHasOtherData ) {
			if ( e.oldValue !== undefined ) {
				// The normal, common case: Apps Script told us the exact
				// previous value, so restore it exactly.
				range.setValue( e.oldValue );
				SpreadsheetApp.getActive().toast( 'Existing tracking numbers can\'t be edited — delete the row and re-add it if it was entered wrong.', 'Edit blocked', 8 );
			} else {
				// Apps Script didn't report the previous value (see the
				// comment above) — there's no way to reconstruct it from
				// here, so say so plainly instead of silently blanking the
				// cell and leaving whoever edited it to wonder what
				// happened. Ctrl+Z is the one guaranteed way back: it walks
				// through Sheets' own undo history, which this script's
				// actions don't erase.
				SpreadsheetApp.getActive().toast( 'This tracking number can\'t be edited, and its original value couldn\'t be automatically restored. Press Ctrl+Z now to undo this edit and get it back.', 'Edit blocked — action needed', 15 );
			}
			return;
		}

		// A genuinely blank row getting its first tracking number — this is
		// the normal "adding a new shipment" case, allowed through, but
		// still checked against every other row for a duplicate.
		var newTrackingNo = normalizeTrackingNo_( e.value );
		if ( newTrackingNo && isDuplicateTrackingNo_( sheet, row, newTrackingNo ) ) {
			range.setValue( '' ); // Safe to blank — this was empty a moment ago, nothing to lose.
			SpreadsheetApp.getActive().toast( 'That tracking number is already used by another row (matched ignoring case, spaces, and hyphens — same as the WordPress plugin\'s own lookup). Tracking numbers must be unique.', 'Edit blocked', 8 );
			return;
		}
	}

	if ( range.getColumn() === STATUS_COL && range.getRow() > HEADER_ROW ) {
		var newStatus = String( e.value || '' ).trim().toLowerCase();
		if ( newStatus && VALID_STATUSES.indexOf( newStatus ) === -1 ) {
			range.setValue( e.oldValue !== undefined ? e.oldValue : '' );
			SpreadsheetApp.getActive().toast( 'Status must be one of: ' + VALID_STATUSES.join( ', ' ) + '.', 'Edit blocked', 8 );
			return;
		}
	}
}

/**
 * Restores the header row to the known-correct EXPECTED_HEADERS values —
 * deliberately NOT based on e.oldValue (unreliable, see handleEdit_() above)
 * since the header has one fixed correct state we already know, so there's
 * no need to reconstruct "what was here before" at all. Handles a multi-cell
 * edit (a paste across several header cells at once), not just a single cell.
 */
function revertHeaderRow_( range ) {
	var startCol = range.getColumn();
	var numCols = range.getNumColumns();
	var sheet = range.getSheet();

	for ( var i = 0; i < numCols; i++ ) {
		var col = startCol + i;
		var correctValue = ( col >= 1 && col <= EXPECTED_HEADERS.length ) ? EXPECTED_HEADERS[ col - 1 ] : '';
		sheet.getRange( HEADER_ROW, col ).setValue( correctValue );
	}
}

/**
 * Same normalization the WP plugin's AJAX lookup uses (class-ajax.php's
 * normalize_tracking_no()) — strip everything but letters/digits, uppercase.
 * Keeping the duplicate check consistent with that means "DPK212654261638" and
 * "dpk 2126 5426 1638" are correctly caught as the same number here too, not
 * just on the WordPress side.
 */
function normalizeTrackingNo_( value ) {
	return String( value || '' ).toUpperCase().replace( /[^A-Z0-9]/g, '' );
}

function isDuplicateTrackingNo_( sheet, editedRow, normalizedValue ) {
	var lastRow = sheet.getLastRow();
	if ( lastRow < 2 ) {
		return false;
	}
	var values = sheet.getRange( 2, TRACKING_NO_COL, lastRow - 1, 1 ).getValues();
	for ( var i = 0; i < values.length; i++ ) {
		var rowNumber = i + 2;
		if ( rowNumber === editedRow ) {
			continue;
		}
		if ( normalizeTrackingNo_( values[ i ][ 0 ] ) === normalizedValue ) {
			return true;
		}
	}
	return false;
}

// ---- Daily integrity check --------------------------------------------------

/**
 * Runs on the installable time-driven trigger set up by
 * createDailyIntegrityTrigger() below. Emails ADMIN_EMAIL only when it
 * finds a problem — silent on a clean day, so the email is a real signal
 * to act on, not noise that becomes easy to ignore.
 *
 * This is a second line of defense, not redundant with onEdit above:
 * onEdit only catches problems introduced *through the UI, one edit at a
 * time*. A paste of many rows at once, an edit made via the Sheets API or
 * a different script, or a duplicate that only becomes a duplicate because
 * of a later edit to a *different* row, can all slip past onEdit — this
 * catches those the next day instead of never.
 */
function dailyIntegrityCheck() {
	var sheet = SpreadsheetApp.getActiveSheet();
	var lastRow = sheet.getLastRow();
	var problems = [];

	var actualHeaders = sheet.getRange( HEADER_ROW, 1, 1, EXPECTED_HEADERS.length ).getValues()[ 0 ]
		.map( function ( value ) { return String( value ).trim().toLowerCase(); } );
	if ( actualHeaders.join( ',' ) !== EXPECTED_HEADERS.join( ',' ) ) {
		problems.push( 'Header row has drifted from the expected schema: ' + EXPECTED_HEADERS.join( ', ' ) );
	}

	if ( lastRow > 1 ) {
		var data = sheet.getRange( 2, 1, lastRow - 1, EXPECTED_HEADERS.length ).getValues();
		var seen = {};

		data.forEach( function ( row, i ) {
			var rowNumber = i + 2;
			var trackingNo = normalizeTrackingNo_( row[ 0 ] );
			var status = String( row[ 4 ] ).trim().toLowerCase();

			if ( trackingNo ) {
				if ( seen[ trackingNo ] ) {
					problems.push( 'Row ' + rowNumber + ': duplicate tracking number "' + row[ 0 ] + '" (also row ' + seen[ trackingNo ] + ')' );
				} else {
					seen[ trackingNo ] = rowNumber;
				}
			}

			if ( status && VALID_STATUSES.indexOf( status ) === -1 ) {
				problems.push( 'Row ' + rowNumber + ': invalid status "' + row[ 4 ] + '"' );
			}
		} );
	}

	if ( problems.length > 0 ) {
		MailApp.sendEmail(
			ADMIN_EMAIL,
			'SpeedLine Tracking sheet — integrity check found issues',
			'The daily integrity check on the SpeedLine Tracking sheet found:\n\n' +
				problems.join( '\n' ) +
				'\n\nSheet: ' + SpreadsheetApp.getActive().getUrl()
		);
	}
}

// ---- One-time setup functions ----------------------------------------------

/**
 * The header row gets a hard lock (only the current editor stays an
 * editor) — it should never change, full stop.
 *
 * The china_tracking column deliberately gets WARNING-ONLY protection
 * instead, not a hard lock. A hard lock on the whole column would also
 * block adding brand-new rows with new tracking numbers, which is normal,
 * expected editing — Sheets' native protection has no concept of "lock
 * existing values but allow new ones," only "lock this range" or don't.
 * That conditional rule (new value into an empty cell = fine, overwriting
 * an existing value = blocked) is what onEdit() above actually enforces;
 * this protection is just an extra "are you sure?" speed bump layered on
 * top of it, not the real enforcement mechanism.
 */
function setupProtectedRanges() {
	var sheet = SpreadsheetApp.getActiveSheet();
	var me = Session.getEffectiveUser();

	var headerRange = sheet.getRange( HEADER_ROW, 1, 1, EXPECTED_HEADERS.length );
	var headerProtection = headerRange.protect().setDescription( 'SpeedLine header row — locked' );
	// Add yourself as an editor BEFORE removing the existing ones — the other
	// order can throw if your own edit access comes from a Google Group
	// membership rather than being added individually (removing the group
	// first would revoke the access you're currently relying on to run this).
	headerProtection.addEditor( me );
	headerProtection.removeEditors( headerProtection.getEditors() );
	if ( headerProtection.canDomainEdit() ) {
		headerProtection.setDomainEdit( false );
	}

	var rowHeadroom = 1000; // Room for future rows beyond whatever's filled in today.
	var trackingNoRange = sheet.getRange( 2, TRACKING_NO_COL, rowHeadroom, 1 );
	var trackingNoProtection = trackingNoRange.protect().setDescription( 'SpeedLine china_tracking column — confirm before editing' );
	trackingNoProtection.setWarningOnly( true );

	SpreadsheetApp.getActive().toast( 'Header row locked; china_tracking column has a warning-only protection.', 'Setup complete', 5 );
}

function setupStatusDropdown() {
	var sheet = SpreadsheetApp.getActiveSheet();
	var rowHeadroom = 1000;
	var rule = SpreadsheetApp.newDataValidation()
		.requireValueInList( VALID_STATUSES, true )
		.setAllowInvalid( false )
		.setHelpText( 'Status must be one of: ' + VALID_STATUSES.join( ', ' ) )
		.build();
	sheet.getRange( 2, STATUS_COL, rowHeadroom, 1 ).setDataValidation( rule );
	SpreadsheetApp.getActive().toast( 'Status dropdown applied to column E.', 'Setup complete', 5 );
}

function createDailyIntegrityTrigger() {
	// Idempotent: clears any existing trigger(s) for this function first, so
	// running this setup function more than once never results in duplicate
	// daily emails.
	ScriptApp.getProjectTriggers().forEach( function ( trigger ) {
		if ( trigger.getHandlerFunction() === 'dailyIntegrityCheck' ) {
			ScriptApp.deleteTrigger( trigger );
		}
	} );

	ScriptApp.newTrigger( 'dailyIntegrityCheck' )
		.timeBased()
		.atHour( 6 )
		.everyDays( 1 )
		.create();

	SpreadsheetApp.getActive().toast( 'Daily integrity check scheduled for ~6am.', 'Setup complete', 5 );
}
