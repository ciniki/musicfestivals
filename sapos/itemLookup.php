<?php
//
// Description
// ===========
// This function searches the exhibit items for sale.
//
// Arguments
// =========
// 
// Returns // ======= //
function ciniki_musicfestivals_sapos_itemLookup($ciniki, $tnid, $args) {

    if( !isset($args['object']) || $args['object'] == '' 
        || !isset($args['object_id']) || $args['object_id'] == '' 
        ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.386', 'msg'=>'No item specified'));
    }

    //
    // Check a customer has been logged in
    //
    if( !isset($args['customer_id']) || $args['customer_id'] == 0 ) {
        return array('stat'=>'warn', 'err'=>array('code'=>'ciniki.musicfestivals.387', 'msg'=>'You must add a customer first'));
    }

    ciniki_core_loadMethod($ciniki, 'ciniki', 'users', 'private', 'dateFormat');
    $date_format = ciniki_users_dateFormat($ciniki);

    //
    // Lookup the class 
    //
    if( $args['object'] == 'ciniki.musicfestivals.class' ) {
        //
        // Load current festival
        //
/*        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'loadCurrentFestival');
        $rc = ciniki_musicfestivals_loadCurrentFestival($ciniki, $tnid);
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.426', 'msg'=>'', 'err'=>$rc['err']));
        }
        $festival = $rc['festival']; */

        //
        // Search classes by code or name
        //
        $strsql = "SELECT classes.id, "
            . "classes.festival_id, "
            . "classes.code, "
            . "classes.name, "
            . "classes.earlybird_fee, "
            . "classes.fee, "
            . "classes.virtual_fee, "
            . "categories.name AS category_name, "
            . "sections.name AS section_name "
            . "FROM ciniki_musicfestival_classes AS classes "
            . "INNER JOIN ciniki_musicfestival_categories AS categories ON ("
                . "classes.category_id = categories.id "
                . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_sections AS sections ON ("
                . "categories.section_id = sections.id "
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
//            . "WHERE classes.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
            . "WHERE classes.id = '" . ciniki_core_dbQuote($ciniki, $args['object_id']) . "' "
            . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "";
        $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'class');
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.388', 'msg'=>'Unable to load class', 'err'=>$rc['err']));
        }
        if( !isset($rc['class']) ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.389', 'msg'=>'Unable to find requested class'));
        }
        $item = $rc['class'];

        //
        // Load the festival
        //
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'festivalLoad');
        $rc = ciniki_musicfestivals_festivalLoad($ciniki, $tnid, $item['festival_id']);
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $festival = $rc['festival'];
        
        $item['flags'] = 0x28;
        if( ($festival['flags']&0x0100) == 0x0100 ) {
            $item['description'] = $item['section_name'] . ' - ' . $item['category_name'] . ' - ' . $item['name'];
        } else {
            $item['description'] = $item['name'];
        }
        $item['object'] = 'ciniki.musicfestivals.class';
        $item['object_id'] = $item['id'];
        $item['price_id'] = 0;
        $item['quantity'] = 1;
        $item['taxtype_id'] = 0;
        $item['notes'] = '';
        $item['unit_amount'] = $item['fee'];
        $item['unit_discount_amount'] = 0;
        $item['unit_discount_percentage'] = 0;
        if( $festival['earlybird'] == 'yes' && $item['earlybird_fee'] > 0 ) {
            $item['unit_amount'] = $item['earlybird_fee'];
        }

        return array('stat'=>'ok', 'item'=>$item);
    }

/*    if( $args['object'] == 'ciniki.musicfestivals.cr' ) {
        //
        // Check the CR exists
        //
        $item = [
            'object' => 'ciniki.musicfestivals.cr',
            'object_id' => $args['object_id'],
            'flags' => 0,
            'price_id' => 0,
            'quantity' => 1,
            'taxtype_id' => 0,
            'notes' => '',
            'description' => 'Change Request #' . sprintf("%04d", $cr
            ];
    } */

    return array('stat'=>'ok');        
}
?>
