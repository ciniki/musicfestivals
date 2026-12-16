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
function ciniki_musicfestivals_wng_festivalLoad(&$ciniki, $tnid, $request) {

    //
    // Get the current festival
    //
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
        . "WHERE tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' ";
    if( $request['uri_split'][0] == 'cpi' && isset($_POST['festival-id']) && $_POST['festival-id'] > 0 ) {
        //
        // Check if already cached
        //
        if( isset($ciniki['cache']['ciniki.musicfestivals']["festival-{$_POST['festival-id']}"]) ) {
            return array('stat'=>'ok', 'festival'=>$ciniki['cache']['ciniki.musicfestivals']["festival-{$_POST['festival-id']}"]);
        }
        $strsql .= "AND id = '" . ciniki_core_dbQuote($ciniki, $_POST['festival-id']) . "' ";
    } else {
        $strsql .= "AND permalink = '" . ciniki_core_dbQuote($ciniki, $request['uri_split'][2]) . "' ";
    }
    $strsql .= "AND status = 30 "        // Current
        . "ORDER BY start_date DESC "
        . "";
    $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'festival');
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.259', 'msg'=>'Unable to load festival', 'err'=>$rc['err']));
    }
    if( !isset($rc['festival']) ) {
        // No festivals published, no items to return
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.254', 'msg'=>'Unable to find festival'));
    }
    $festival = $rc['festival'];

    //
    // Check if cached
    //
    if( isset($ciniki['cache']['ciniki.musicfestivals']["festival-{$festival['id']}"]) ) {
        return array('stat'=>'ok', 'festival'=>$ciniki['cache']['ciniki.musicfestivals']["festival-{$festival['id']}"]);
    }

    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'loadCurrentFestival');
    $rc = ciniki_musicfestivals_loadCurrentFestival($ciniki, $tnid, $festival);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }

    $ciniki['cache']['ciniki.musicfestivals']["festival-{$festival['id']}"] = $rc['festival'];

    return $rc;
}
?>
