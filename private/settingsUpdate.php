<?php
//
// Description
// -----------
// This function will update the festival settings from the supplier array.
// 
// Arguments
// ---------
// ciniki: 
// tnid:            The ID of the current tenant.
// festival_id:     The ID of the festival
// args:            The array to search for the settings in.
// 
// Returns
// ---------
// 
function ciniki_musicfestivals_settingsUpdate(&$ciniki, $tnid, $festival_id, $args) {

    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'objectAdd');
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'objectUpdate');

    //
    // Load the tenant settings
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'private', 'intlSettings');
    $rc = ciniki_tenants_intlSettings($ciniki, $tnid);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $intl_timezone = $rc['settings']['intl-default-timezone'];
    
    //
    // Get the current settings
    //
    $strsql = "SELECT id, uuid, detail_key, detail_value "
        . "FROM ciniki_musicfestival_settings "
        . "WHERE festival_id = '" . ciniki_core_dbQuote($ciniki, $festival_id) . "' "
        . "AND tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "";
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'settings', 'fname'=>'detail_key', 'fields'=>array('id', 'uuid', 'detail_key', 'detail_value')),
        ));
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $settings = array();
    if( isset($rc['settings']) ) {
        $settings = $rc['settings'];
    }

    // FIXME: Some of the settings in db ciniki_musicfestivals need to move into settings
    //
    // Check for any settings and add/update
    //
    $valid_settings = array(
        'pdf-font-name',
        'syllabus-rules-include', 
        'syllabus-class-icons', 
        'syllabus-section-images',
        'program-separate-classes',
        'program-class-format',
        'schedule-division-header-format',
        'schedule-division-header-labels',
        'schedule-separate-classes',
        'schedule-class-format',
        'schedule-names',
        'schedule-include-pronouns',
        'schedule-titles',
        'schedule-video-urls',
        'schedule-header',
        'schedule-footer',
        'schedule-footerdate',
        'schedule-section-page-break',
        'schedule-division-page-break',
        'schedule-date-format',
        'schedule-continued-label',
        'schedule-word-template',
        'runsheets-page-orientation',
        'runsheets-page-layout',
        'runsheets-font-size',
        'runsheets-include-pronouns',
        'runsheets-separate-classes',
        'runsheets-class-format',
        'runsheets-timeslot-description',
        'runsheets-accolades-list',
        'runsheets-timeslot-singlepage',
        'runsheets-perftime-show',
        'runsheets-mark',
        'runsheets-placement',
        'runsheets-level',
        'runsheets-advance-to',
        'runsheets-titles',
        'runsheets-internal-notes',
        'runsheets-registration-runnotes',
        'runsheets-registration-notes',
        'runsheets-competitor-notes',
        'runsheets-competitor-age',
        'runsheets-competitor-city',
        'runsheets-footer-msg',
        'comments-header-adjudicator',
        'comments-include-pronouns',
        'comments-titles',
        'comments-class-format',
        'comments-timeslot-datetime',
        'comments-mark-ui',
        'comments-mark-adjudicator',
        'comments-mark-competitor',
        'comments-mark-pdf',
        'comments-mark-label',
        'comments-placement-ui',
        'comments-placement-adjudicator',
        'comments-placement-competitor',
        'comments-placement-pdf',
        'comments-placement-label',
        'comments-placement-autofill',
        'comments-placement-options',
        'comments-level-ui',
        'comments-level-adjudicator',
        'comments-level-competitor',
        'comments-level-pdf',
        'comments-level-label',
        'comments-level-autofill',
        'comments-adjudicator-signature',
        'comments-adjudicator-fontsig',
        'comments-adjudicator-line',
        'comments-footer-msg',
        'comments-paper-size',
        'comments-sorting',
        'adjudicators-categories',
        'adjudications-online-live',
        'adjudications-runsheets-live',
        'adjudications-runsheets-virtual',
        'adjudications-online-intro',
        'adjudications-virtual-instructions',
        'adjudications-live-instructions',
        'adjudications-online-review',
        'certificates-include-pronouns',
        'certificates-class-format',
        'certificates-use-group-numpeople',
        'certificates-sorting',
        'classlabels-avery-template',
        'classlabels-class-section',
        'classlabels-class-category',
        'classlabels-class-name',
        'age-restriction-msg',
        'waiver-general-name',
        'waiver-general-title',
        'waiver-general-msg',
        'waiver-photo-status',
        'waiver-photo-title',
        'waiver-photo-msg',
        'waiver-photo-option-yes',
        'waiver-photo-option-no',
        'waiver-name-status',
        'waiver-name-title',
        'waiver-name-msg',
        'waiver-name-option-yes',
        'waiver-name-option-no',
        'waiver-second-name',
        'waiver-second-title',
        'waiver-second-msg',
        'waiver-third-name',
        'waiver-third-title',
        'waiver-third-msg',
        'president-name',
        'inperson-choice-msg',
        'virtual-choice-msg',
        'customer-type-intro-msg',
        'customer-type-parent-button-label',
        'customer-type-teacher-button-label',
        'customer-type-adult-button-label',
        'recommendation-registration-parent-msg',
        'recommendation-registration-teacher-msg',
        'recommendation-registration-adult-msg',
        'registration-parent-msg',
        'registration-teacher-msg',
        'registration-adult-msg',
        'registration-teacher',
        'registration-participation-label',
        'registration-class-participation',
        'registration-title-label',
        'registration-opus-label',
        'registration-movements-label',
        'registration-musical-label',
        'registration-composer-label',
        'registration-arranger-label',
        'registration-source-label',
        'registration-artwork-label',
        'registration-document-label',
        'registration-wordlinecount-label',
        'registration-length-label',
        'registration-length-format',
        'registration-scheduling-requests', 
        'registration-status-31-label',
        'registration-status-32-label',
        'registration-status-33-label',
        'registration-status-34-label',
        'registration-status-35-label',
        'registration-status-36-label',
        'registration-status-37-label',
        'registration-status-38-label',
        'registration-status-50-label',
        'registration-status-51-label',
        'registration-status-52-label',
        'registration-status-53-label',
        'registration-status-54-label',
        'registration-status-55-label',
        'registration-status-5-colour',
        'registration-status-7-colour',
        'registration-status-10-colour',
        'registration-status-31-colour',
        'registration-status-32-colour',
        'registration-status-33-colour',
        'registration-status-34-colour',
        'registration-status-35-colour',
        'registration-status-36-colour',
        'registration-status-37-colour',
        'registration-status-38-colour',
        'registration-status-50-colour',
        'registration-status-51-colour',
        'registration-status-52-colour',
        'registration-status-53-colour',
        'registration-status-54-colour',
        'registration-status-55-colour',
        'registration-status-70-colour',
        'registration-status-75-colour',
        'registration-status-80-colour',
        'registration-notes-enable',
        'registration-notes-description',
        'registration-crs-enable',
        'registration-crs-deadline',
        'registration-crs-notify-emails',
        'registration-scrutineers-enable',
        'registration-scrutineers-status-10',
        'registration-scrutineers-status-31',
        'registration-scrutineers-status-32',
        'registration-scrutineers-status-33',
        'registration-scrutineers-status-34',
        'registration-scrutineers-status-35',
        'registration-scrutineers-status-36',
        'registration-scrutineers-status-37',
        'registration-scrutineers-status-38',
        'registration-scrutineers-status-39',
        'registration-scrutineers-status-50',
        'registration-scrutineers-status-51',
        'registration-scrutineers-status-52',
        'registration-scrutineers-status-53',
        'registration-scrutineers-status-54',
        'registration-scrutineers-status-55',
        'registration-scrutineers-previous-festival-id',
        'registration-scrutineers-previous-placements',
        'registration-title-help',
        'registration-opus-help',
        'registration-movements-help',
        'registration-musical-help',
        'registration-composer-help',
        'registration-arranger-help',
        'registration-perftime-help',
        'registration-videourl-help',
        'registration-orgfilename-help',
        'registration-backtrack-help',
        'registration-artwork-help',
        'registration-document-help',
        'registration-wordlinecount-help',
        'registration-teacher-transfers',
        'registration-transfers-email-subject',
        'registration-transfers-email-message',
        'registrations-class-format',
        'ui-registrations-class-format',
        'ui-registrations-count-status-5',
        'ui-registrations-count-status-70',
        'ui-registrations-count-status-75',
        'ui-registrations-count-status-77',
        'ui-registrations-count-status-80',
        'provincials-status-r30-colour',
        'provincials-status-r35-colour',
        'provincials-status-r50-colour',
        'provincials-status-r55-colour',
        'provincials-status-r60-colour',
        'provincials-status-r70-colour',
        'provincials-status-r90-colour',
        'provincials-status-a30-colour',
        'provincials-status-a35-colour',
        'provincials-status-a50-colour',
        'provincials-status-a55-colour',
        'provincials-status-a60-colour',
        'provincials-status-a70-colour',
        'provincials-status-a90-colour',
        'provincials-email-invite-subject',
        'provincials-email-invite-message',
        'provincials-invite-confirm-message',
        'provincials-invite-decline-message',
        'provincials-email-register-live-subject',
        'provincials-email-register-live-message',
        'provincials-email-register-virtual-subject',
        'provincials-email-register-virtual-message',
        'provincials-email-register-reminder-subject',
        'provincials-email-register-reminder-message',
        'provincials-recommendation-sheets-intro',
        'provincials-smtp-from-name',
        'provincials-smtp-from-address',
        'competitor-label-singular',
        'competitor-label-plural',
        'competitor-admin-fee',
        'competitor-parent-msg',
        'competitor-teacher-msg',
        'competitor-adult-msg',
        'competitor-individual-age',
        'competitor-individual-age-label',
        'competitor-individual-study-level',
        'competitor-individual-study-level-label',
        'competitor-individual-last-exam',
        'competitor-individual-last-exam-label',
        'competitor-individual-instrument',
        'competitor-individual-phone-cell-label',
        'competitor-individual-phone-home',
        'competitor-individual-phone-home-label',
        'competitor-individual-phone-work',
        'competitor-individual-phone-work-label',
        'competitor-individual-email-confirm',
        'competitor-individual-etransfer-email',
        'competitor-individual-etransfer-email-label',
        'competitor-individual-etransfer-email-confirm',
        'competitor-individual-school',
        'competitor-individual-school-label',
        'competitor-individual-notes-enable',
        'competitor-individual-disable',
        'competitor-group-organization',
        'competitor-group-organization-label',
        'competitor-group-conductor',
        'competitor-group-age',
        'competitor-group-age-label',
        'competitor-group-grade',
        'competitor-group-grade-label',
        'competitor-group-parent-msg',
        'competitor-group-teacher-msg',
        'competitor-group-adult-msg',
        'competitor-group-instrument',
        'competitor-group-parent-label',
        'competitor-group-phone-cell-label',
        'competitor-group-phone-home',
        'competitor-group-phone-home-label',
        'competitor-group-phone-work',
        'competitor-group-phone-work-label',
        'competitor-group-email-confirm',
        'competitor-group-etransfer-email',
        'competitor-group-etransfer-email-label',
        'competitor-group-etransfer-email-confirm',
        'competitor-group-school',
        'competitor-group-school-label',
        'competitor-group-notes-enable',
        'competitor-group-disable',
        'provincial-festival-id',
        'scheduling-age-show',
        'scheduling-group-size-show',
        'scheduling-draft-show',
        'scheduling-submitted-show',
        'scheduling-disqualified-show',
        'scheduling-withdrawn-show',
        'scheduling-cancelled-show',
        'scheduling-city-show',
        'scheduling-teacher-show',
        'scheduling-accompanist-show',
        'scheduling-at-times',
        'advanced-scheduler-num-divisions',
        'advanced-scheduler-unscheduled-column',
        'advanced-scheduler-timeslot-descriptions',
        'advanced-scheduler-titles-show',
        'scheduling-seconds-show',
        'scheduling-timeslot-length',
        'scheduling-timeslot-startnum',
        'scheduling-warmup-times',
        'scheduling-timeslot-linking',
        'scheduling-linked-playoffs-placement',
        'scheduling-perftime-rounding',
        'scheduling-timeslot-autoshift',
        'scheduling-division-shortnames',
        'scheduling-timeslot-shortnames',
        'scheduling-competitor-colors',
        'scheduling-division-sorting',
        'locations-categories',
//        'locations-disciplines',
        'accolades-footer-msg',
        'accolades-include-descriptions',
        'accolades-include-donatedby',
        'accolades-include-amount',
        'dailyvenuecompetitors-sort-order',
        'dailyvenuecompetitors-music-check',
        'dailyvenuecompetitors-accompanist-info',
        'dailyvenuecompetitors-warmup-times',
        'volunteers-roles',                 // comma delimited list
        'volunteers-default-roles',         // comma delimited list of default roles to assign 
        'volunteers-skills',                // comma delimited list
        'volunteers-disciplines',           // comma delimited list
        'volunteers-availability-days',     // comma delimited list of days
        'volunteers-availability-times',    // comma delimited list of times
        'volunteers-default-shifts',        // json object with default shifts to add when adding division **future**
        'volunteers-account-menu',          // Enable the account menu for logins
        'volunteers-signup-review',         // Review volunteer signups, require approval
        'volunteers-shift-signup-review',   // Review shift signups, require approval
        'volunteers-profile-signup-intro',     // Profile form intro when signing up
        'volunteers-profile-edit-intro',     // Profile form intro when editing
        'volunteers-applied-msg',           // The message to display when a volunteer has applied.
        'volunteers-discipline-format',     // Where to pull the discipline from
        'volunteers-account-cancel',        // Is customer allowed to cancel
        'volunteers-conflict-checker',      // Check for conflicts when volunteers signup for a shift
        'volunteers-cancel-notify-emails',  // The emails to notify when a person cancels a shift
        'volunteers-approve-assignments',   // Used to enable approval requirement
        'volunteers-email-approved-subject',
        'volunteers-email-approved-message',
        'volunteers-email-shift-assigned-subject',
        'volunteers-email-shift-assigned-message',
        'volunteers-email-shift-changed-subject',
        'volunteers-email-shift-changed-message',
        'volunteers-email-shift-cancelled-subject',
        'volunteers-email-shift-cancelled-message',
        'volunteers-email-reminder-7day-subject',
        'volunteers-email-reminder-7day-message',
        'volunteers-email-reminder-24hour-subject',
        'volunteers-email-reminder-24hour-message',
        'volunteers-smtp-from-name',
        'volunteers-smtp-from-address',
        'volunteers-account-shift-selector',
        'site-base-url',                    // The base url of the website hosted on Ciniki, including https://
        'multiple-adjudicator-documents',   // Admin option to enable documents that support multiple adjudicators
        );

    //
    // Setup the allow role descriptions
    //
    if( isset($settings['volunteers-roles']['detail_value']) && $settings['volunteers-roles']['detail_value'] != '' ) {
        $roles = preg_split('/\s*,\s*/', trim($settings['volunteers-roles']['detail_value']));
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'makePermalink');
        foreach($roles as $role) {
            $role = ciniki_core_makePermalink($ciniki, $role);
            $valid_settings[] = 'volunteers-role-' . $role . '-description';
        }
    }
    foreach($valid_settings as $field) {
        if( isset($args[$field]) ) {
            if( $field == 'registration-crs-deadline' ) {
                try {
                    $dt = new DateTime($args[$field], new DateTimezone($intl_timezone));
                    $dt->setTimezone(new DateTimezone('UTC'));
                } catch(Exception $e) {
                    return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1093', 'msg'=>'Invalid Date Format: ' . $args[$field], 'pmsg'=>$e->getMessage()));
                }
                $args[$field] = $dt->format('Y-m-d H:i:s');
            }
            if( $field == 'competitor-admin-fee' ) {
                $args[$field] = preg_replace("/[^0-9\.]/", '', $args[$field]);
            }
            if( isset($settings[$field]['detail_value']) && $settings[$field]['detail_value'] != $args[$field] ) {
                //
                // Update the setting
                //
                $rc = ciniki_core_objectUpdate($ciniki, $tnid, 'ciniki.musicfestivals.setting', $settings[$field]['id'],
                    array('detail_value'=>$args[$field]), 
                    0x04);
                if( $rc['stat'] != 'ok' ) {
                    return $rc;
                }
            } else if( !isset($settings[$field]) ) {
                //
                // Add the setting
                //
                $rc = ciniki_core_objectAdd($ciniki, $tnid, 'ciniki.musicfestivals.setting', 
                    array('festival_id'=>$festival_id, 'detail_key'=>$field, 'detail_value'=>$args[$field]), 
                    0x04);
                if( $rc['stat'] != 'ok' ) {
                    return $rc;
                }
            }
            //
            // Check if other updates should be run
            //
            if( $field == 'scheduling-division-shortnames' && $args[$field] != 'manual' ) {
                ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'shortnamesUpdate');
                $rc = ciniki_musicfestivals_shortnamesUpdate($ciniki, $tnid, [
                    'type' => 'division',
                    'format' => $args[$field],
                    'festival_id' => $festival_id,
                    ]);
            }
            elseif( $field == 'scheduling-timeslot-shortnames' && $args[$field] != 'manual' ) {
                ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'shortnamesUpdate');
                $rc = ciniki_musicfestivals_shortnamesUpdate($ciniki, $tnid, [
                    'type' => 'timeslot',
                    'format' => $args[$field],
                    'festival_id' => $festival_id,
                    ]);
            }
        }
    }

    return array('stat'=>'ok');
}
?>
