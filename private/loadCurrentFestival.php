<?php
//
// Description
// -----------
// Load the current festival
// 
// Arguments
// ---------
// ciniki: 
// tnid:            The ID of the current tenant.
// 
// Returns
// ---------
// 
function ciniki_musicfestivals_loadCurrentFestival(&$ciniki, $tnid, $festival = null) {

    if( isset($festival) && isset($festival['id']) && isset($ciniki['cache']['ciniki.musicfestivals']["festival-{$festival['id']}"]) ) {
        return array('stat'=>'ok', 'festival'=>$ciniki['cache']['ciniki.musicfestivals']["festival-{$_POST['festival-id']}"]);
    }

    //
    // Get the current festival
    //
    if( $festival == null ) {
        $strsql = "SELECT id, "
            . "permalink, "
            . "name, "
            . "start_date, "
            . "end_date, "
            . "DATE_FORMAT(end_date, '%Y') AS year, "
            . "status, "
            . "flags, "
            . "earlybird_date, "
            . "live_date, "
            . "virtual_date, "
            . "titles_end_dt, "
            . "accompanist_end_dt, "
            . "upload_end_dt, "
            . "document_logo_id, "
            . "document_header_msg, "
            . "document_footer_msg "
            . "FROM ciniki_musicfestivals "
            . "WHERE tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "AND status = 30 "        // Current
            . "ORDER BY start_date DESC "
            . "LIMIT 1 "
            . "";
        $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'festival');
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1691', 'msg'=>'Unable to load festival', 'err'=>$rc['err']));
        }
        if( !isset($rc['festival']) ) {
            // No festivals published, no items to return
            return array('stat'=>'ok', 'items'=>array());
        }
        $festival = $rc['festival'];
    }

    //
    // Load festival settings
    //
    $strsql = "SELECT detail_key, detail_value "
        . "FROM ciniki_musicfestival_settings "
        . "WHERE ciniki_musicfestival_settings.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "AND ciniki_musicfestival_settings.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQueryList2');
    $rc = ciniki_core_dbQueryList2($ciniki, $strsql, 'ciniki.musicfestivals', 'settings');
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.352', 'msg'=>'Unable to load settings', 'err'=>$rc['err']));
    }
    if( isset($rc['settings']) ) {
        foreach($rc['settings'] as $k => $v) {
            $festival[$k] = $v;
        }
    }

    //
    // Determine which dates are still open for the festival
    //
    $now = new DateTime('now', new DateTimezone('UTC'));
    $festival['live_end_dt'] = new DateTime($festival['live_date'], new DateTimezone('UTC'));
    $titles_end_dt = new DateTime($festival['titles_end_dt'], new DateTimezone('UTC'));
    $accompanist_end_dt = new DateTime($festival['accompanist_end_dt'], new DateTimezone('UTC'));
    $upload_end_dt = new DateTime($festival['upload_end_dt'], new DateTimezone('UTC'));
    if( ($festival['flags']&0x20) == 0x20 ) {
        $earlybird_dt = new DateTime($festival['earlybird_date'], new DateTimezone('UTC'));
        $festival['earlybird'] = (($festival['flags']&0x01) == 0x01 && $earlybird_dt > $now ? 'yes' : 'no');
    } else {
        $festival['earlybird'] = 'no';
    }
    $festival['live'] = (($festival['flags']&0x01) == 0x01 && $festival['live_end_dt'] > $now ? 'yes' : 'no');
    if( ($festival['flags']&0x02) == 0x02 ) {
        $festival['virtual_end_dt'] = new DateTime($festival['virtual_date'], new DateTimezone('UTC'));
        $festival['virtual'] = (($festival['flags']&0x03) == 0x03 && $festival['virtual_end_dt'] > $now ? 'yes' : 'no');
    } else {
        $festival['virtual'] = 'no';
    }
    if( ($festival['flags']&0x10) == 0x10 ) {   // Adjudication Plus
        $festival['earlybird_plus_live'] = $festival['earlybird'];
        $festival['plus_live'] = $festival['live'];
    } else {
        $festival['earlybird_plus_live'] = 'no';
        $festival['plus_live'] = 'no';
    }
    $festival['edit'] = ($titles_end_dt > $now ? 'yes' : 'no');
    $festival['edit-accompanist'] = ($accompanist_end_dt > $now ? 'yes' : 'no');
//    $festival['upload'] = (($festival['flags']&0x03) == 0x03 && $upload_end_dt > $now ? 'yes' : 'no');
    $festival['upload'] = ($upload_end_dt > $now ? 'yes' : 'no');

    if( !isset($festival['competitor-label-singular']) || $festival['competitor-label-singular'] == '' ) {
        $festival['competitor-label-singular'] = 'Competitor';
    }
    if( !isset($festival['competitor-label-plural']) || $festival['competitor-label-plural'] == '' ) {
        $festival['competitor-label-plural'] = 'Competitors';
    }

    //
    // Set up for Change Requests
    //
    if( isset($festival['registration-crs-deadline']) && $festival['registration-crs-deadline'] != '' ) {
        $dt = new DateTime($festival['registration-crs-deadline'], new DateTimezone('UTC'));
        if( $now < $dt ) {
            $festival['registration-crs-open'] = 'yes';
        }
    }

    $ciniki['cache']['ciniki.musicfestivals']["festival-{$festival['id']}"] = $festival;

    return array('stat'=>'ok', 'festival'=>$festival);
}
?>
