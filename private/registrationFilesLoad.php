<?php
//
// Description
// -----------
// Load the registration files for a registration
// 
// Arguments
// ---------
// ciniki: 
// tnid:            The ID of the current tenant.
// 
// Returns
// ---------
// 
function ciniki_musicfestivals_registrationFilesLoad(&$ciniki, $tnid, $args) {



    $strsql = "SELECT files.id, "
        . "files.uuid, "
        . "files.filename, "
        . "files.sequence, "
        . "files.bytes "
        . "FROM ciniki_musicfestival_registration_files AS files "
        . "WHERE files.registration_id = '" . ciniki_core_dbQuote($ciniki, $args['registration_id']) . "' "
        . "AND files.ftype = '" . (isset($args['ftype']) ? $args['ftype'] : 0) . "' "
        . "AND files.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "ORDER BY files.sequence, files.filename "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
    $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'files', 'fname'=>'id', 'fields'=>array('id', 'uuid', 'filename', 'sequence', 'bytes')),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.771', 'msg'=>'Unable to load files', 'err'=>$rc['err']));
    }
    $files = isset($rc['files']) ? $rc['files'] : array();

    foreach($files as $fid => $file) {
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'humanBytes');
        $files[$fid]['bytes_text'] = ciniki_core_humanBytes($ciniki, $file['bytes'], 0);
    }

    return array('stat'=>'ok', 'files'=>$files);
}
?>
