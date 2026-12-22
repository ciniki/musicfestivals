<?php
//
// Description
// ===========
// This method can only update sequence, otherwise delete and add new file
//
// Arguments
// ---------
//
// Returns
// -------
//
function ciniki_musicfestivals_registrationFileUpdate(&$ciniki) {
    //
    // Find all the required and optional arguments
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'prepareArgs');
    $rc = ciniki_core_prepareArgs($ciniki, 'no', array(
        'tnid'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Tenant'),
        'file_id'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'File'),
        'sequence'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Order'),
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
    $rc = ciniki_musicfestivals_checkAccess($ciniki, $args['tnid'], 'ciniki.musicfestivals.registrationFileUpdate');
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }

    //
    // Get the current file
    //
    $strsql = "SELECT id, "
        . "festival_id, "
        . "registration_id, "
        . "sequence "
        . "FROM ciniki_musicfestival_registration_files "
        . "WHERE id = '" . ciniki_core_dbQuote($ciniki, $args['file_id']) . "' "
        . "AND tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
        . "";
    $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'file');
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1175', 'msg'=>'Unable to load file', 'err'=>$rc['err']));
    }
    if( !isset($rc['file']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1176', 'msg'=>'Unable to find requested section'));
    }
    $file = $rc['file'];

    //
    // Start transaction
    //
    if( $args['sequence'] != $file['sequence'] ) {
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbTransactionStart');
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbTransactionRollback');
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbTransactionCommit');
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbAddModuleHistory');
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'objectUpdate');
        $rc = ciniki_core_dbTransactionStart($ciniki, 'ciniki.musicfestivals');
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }

        $rc = ciniki_core_objectUpdate($ciniki, $args['tnid'], 'ciniki.musicfestivals.registrationfile', $args['file_id'], $args, 0x04);
        if( $rc['stat'] != 'ok' ) {
            ciniki_core_dbTransactionRollback($ciniki, 'ciniki.musicfestivals');
            return $rc;
        }

        //
        // Check if sequences should be updated
        //
        if( isset($args['sequence']) ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'sequencesUpdate');
            $rc = ciniki_core_sequencesUpdate($ciniki, $args['tnid'], 'ciniki.musicfestivals.registrationfile', 
                'registration_id', $file['registration_id'], $args['sequence'], $file['sequence']);
            if( $rc['stat'] != 'ok' ) {
                ciniki_core_dbTransactionRollback($ciniki, 'ciniki.musicfestivals');
                return $rc;
            }
        }

        //
        // Commit the transaction
        //
        $rc = ciniki_core_dbTransactionCommit($ciniki, 'ciniki.musicfestivals');
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }

        //
        // Update the last_change date in the tenant modules
        // Ignore the result, as we don't want to stop user updates if this fails.
        //
        ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'private', 'updateModuleChangeDate');
        ciniki_tenants_updateModuleChangeDate($ciniki, $args['tnid'], 'ciniki', 'musicfestivals');
    }

    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'registrationFilesLoad');
    $rc = ciniki_musicfestivals_registrationFilesLoad($ciniki, $args['tnid'], ['registration_id'=>$file['registration_id'], 'ftype'=>30]);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $files = isset($rc['files']) ? $rc['files'] : array();

    return array('stat'=>'ok', 'files'=>$files);
}
?>
