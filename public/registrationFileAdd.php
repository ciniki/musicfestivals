<?php
//
// Description
// -----------
// Add a file to a registration.
// 
// Arguments
// ---------
// ciniki: 
// tnid:            The ID of the current tenant.
// 
// Returns
// ---------
// 
function ciniki_musicfestivals_registrationFileAdd(&$ciniki) {
    //
    // Find all the required and optional arguments
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'prepareArgs');
    $rc = ciniki_core_prepareArgs($ciniki, 'no', array(
        'tnid'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Tenant'),
        'festival_id'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Message'),
        'registration_id'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Message'),
        'ftype'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'File Type'),
        ));
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $args = $rc['args'];

    //
    // Make sure this module is activated, and
    // check permission to run this function for this tenant
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'checkAccess');
    $rc = ciniki_musicfestivals_checkAccess($ciniki, $args['tnid'], 'ciniki.musicfestivals.registrationFileAdd');
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }

    if( !isset($_FILES['uploadfile']['name']) ) {
        return array('stat'=>'warn', 'err'=>array('code'=>'ciniki.musicfestivals.1760', 'msg'=>'No file specified'));
    }

    $args['filename'] = $_FILES['uploadfile']['name'];

    //
    // Get a UUID for use in file
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbUUID');
    $rc = ciniki_core_dbUUID($ciniki, 'ciniki.musicfestivals');
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1763', 'msg'=>'Unable to get a new UUID', 'err'=>$rc['err']));
    }
    $args['uuid'] = $rc['uuid'];

    //
    // Get the next sequence
    //
    $strsql = "SELECT MAX(sequence) AS max_sequence "
        . "FROM ciniki_musicfestival_registration_files "
        . "WHERE registration_id = '" . ciniki_core_dbQuote($ciniki, $args['registration_id']) . "' "
        . "AND tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
        . "";
    $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'max');
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    if( isset($rc['max']['max_sequence']) ) {
        $args['sequence'] = $rc['max']['max_sequence'] + 1;
    }

    //
    // Get the tenant storage directory
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'hooks', 'storageDir');
    $rc = ciniki_tenants_hooks_storageDir($ciniki, $args['tnid'], array());
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $tenant_storage_dir = $rc['storage_dir'];

    //
    // Check to see if an image was uploaded
    //
    if( isset($_FILES['uploadfile']['error']) && $_FILES['uploadfile']['error'] == UPLOAD_ERR_INI_SIZE ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1761', 'msg'=>'Upload failed, file too large.'));
    }
    // FIXME: Add other checkes for $_FILES['uploadfile']['error']

    //
    // Make sure a file was submitted
    //
    if( !isset($_FILES) || !isset($_FILES['uploadfile']) || $_FILES['uploadfile']['tmp_name'] == '' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1762', 'msg'=>'No file specified.'));
    }

    $args['extension'] = preg_replace('/^.*\.([a-zA-Z]+)$/', '$1', $_FILES['uploadfile']['name']);
    $args['bytes'] = $_FILES['uploadfile']['size'];

    //
    // Move the file to ciniki-storage
    //
    $storage_filename = $tenant_storage_dir . '/ciniki.musicfestivals/registrationfiles/' 
        . $args['uuid'][0] . '/' . $args['uuid'];
    if( !is_dir(dirname($storage_filename)) ) {
        if( !mkdir(dirname($storage_filename), 0700, true) ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1764', 'msg'=>'Unable to add file'));
        }
    }

    if( !rename($_FILES['uploadfile']['tmp_name'], $storage_filename) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1765', 'msg'=>'Unable to add file'));
    }

    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'objectAdd');
    $rc = ciniki_core_objectAdd($ciniki, $args['tnid'], 'ciniki.musicfestivals.registrationfile', $args, 0x04);
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1174', 'msg'=>'Unable to add the registrationfile', 'err'=>$rc['err']));
    }
    $file_id = $rc['id'];

    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'registrationFilesLoad');
    $rc = ciniki_musicfestivals_registrationFilesLoad($ciniki, $args['tnid'], ['registration_id'=>$args['registration_id'], 'ftype'=>30]);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $files = isset($rc['files']) ? $rc['files'] : array();

    //
    // Update the last_change date in the tenant modules
    // Ignore the result, as we don't want to stop user updates if this fails.
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'private', 'updateModuleChangeDate');
    ciniki_tenants_updateModuleChangeDate($ciniki, $args['tnid'], 'ciniki', 'musicfestivals');

    return array('stat'=>'ok', 'files'=>$files);
}
?>
