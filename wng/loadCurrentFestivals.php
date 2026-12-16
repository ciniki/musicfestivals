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
function ciniki_musicfestivals_wng_loadCurrentFestivals(&$ciniki, $tnid, &$request) {

    if( isset($ciniki['cache']['ciniki.musicfestivals']['current-festivals']) ) {
        return array('stat'=>'ok', 'festivals'=>$ciniki['cache']['ciniki.musicfestivals']['current-festivals']);
    }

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
        . "WHERE tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "AND status = 30 "        // Current
        . "ORDER BY start_date DESC "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'festivals', 'fname'=>'id', 
            'fields'=>array('id', 'name', 'permalink', 'flags', 
                'earlybird_date', 'live_date', 'virtual_date', 'titles_end_dt', 'accompanist_end_dt', 'upload_end_dt',
                'document_logo_id', 'document_header_msg', 'document_footer_msg',
                ),
            ),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.390', 'msg'=>'Unable to load festivals', 'err'=>$rc['err']));
    }
    if( !isset($rc['festivals']) ) {
        // No festivals published, no items to return
        return array('stat'=>'ok', 'items'=>array());
    }
    $festivals = $rc['festivals'];

    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'loadCurrentFestival');
    foreach($festivals as $fid => $festival) {
        $rc = ciniki_musicfestivals_loadCurrentFestival($ciniki, $tnid, $festival);
        if( isset($rc['festival']) ) {
            $festivals[$fid] = $rc['festival'];
        }
        $ciniki['cache']['ciniki.musicfestivals']["festival-{$festival['id']}"] = $rc['festival'];
    }

    $ciniki['cache']['ciniki.musicfestivals']['current-festivals'] = $festivals;

    return array('stat'=>'ok', 'festivals'=>$festivals);
}
?>
