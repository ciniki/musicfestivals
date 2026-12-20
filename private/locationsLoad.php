<?php
//
// Description
// ===========
// This function will load the locations
//
// Arguments
// ---------
// api_key:
// auth_token:
// tnid:         The ID of the tenant the volunteer is attached to.
// volunteer_id:          The ID of the volunteer to get the details for.
//
// Returns
// -------
//
function ciniki_musicfestivals_locationsLoad($ciniki, $tnid, $festival_id) {

    //
    // Build the list of buildings/locations
    //
    $strsql = "SELECT buildings.id, "
        . "buildings.festival_id, "
        . "buildings.name, "
        . "buildings.permalink, "
        . "IF(buildings.shortname <> '', buildings.shortname, buildings.name) AS shortname, "
        . "buildings.address1, "
        . "buildings.city, "
        . "buildings.province, "
        . "buildings.postal, "
        . "locations.id AS location_id, "
        . "locations.roomname, "
        . "locations.name AS location_name, "
        . "IF(locations.shortname <> '', locations.shortname, locations.name) AS location_shortname "
        . "FROM ciniki_musicfestival_buildings AS buildings "
        . "INNER JOIN ciniki_musicfestival_locations AS locations ON ("
            . "buildings.id = locations.building_id ";
    if( $festival_id > 0 ) {
        $strsql .= "AND locations.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival_id) . "' ";
    }
    $strsql .= "AND locations.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") ";
    if( $festival_id > 0 ) {
        $strsql .= "WHERE buildings.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival_id) . "' "
            . "AND buildings.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' ";
    } else {
        $strsql .= "WHERE buildings.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' ";
    }
    $strsql .= "ORDER BY buildings.sequence, buildings.name, locations.sequence, locations.name "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
    $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'buildings', 'fname'=>'id', 
            'fields'=>array('id', 'festival_id', 'name', 'permalink', 'shortname', 'address1', 'city', 'province', 'postal'),
            ),
        array('container'=>'rooms', 'fname'=>'location_id', 
            'fields'=>array('id'=>'location_id', 'roomname', 'name'=>'location_name', 'shortname'=>'location_shortname'),
            ),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1240', 'msg'=>'Unable to load buildings', 'err'=>$rc['err']));
    }
    $buildings = isset($rc['buildings']) ? $rc['buildings'] : array();

    $festival_prefix = '';

    $locations = [];
    foreach($buildings as $building) {
        if( $festival_id == 0 ) {
            $festival_prefix = $building['festival_id'] . ':';
        }
        if( count($building['rooms']) > 1 ) {
            $locations["{$festival_prefix}ciniki.musicfestivals.building:{$building['id']}"] = [
                'id' => 'ciniki.musicfestivals.building:' . $building['id'],
                'object' => 'ciniki.musicfestivals.building',
                'object_id' => $building['id'],
                'name' => $building['name'],
                'permalink' => $building['permalink'],
                'address1' => $building['address1'],
                'city' => $building['city'],
                'province' => $building['province'],
                'postal' => $building['postal'],
                'shortname' => $building['shortname'],
                'building_name' => $building['name'],
                'roomname' => '',
                ];
            foreach($building['rooms'] as $room) {
                $locations["{$festival_prefix}ciniki.musicfestivals.location:{$room['id']}"] = [
                    'id' => 'ciniki.musicfestivals.location:' . $room['id'],
                    'object' => 'ciniki.musicfestivals.location',
                    'object_id' => $room['id'],
                    'name' => $room['name'],
                    'permalink' => $building['permalink'],
                    'address1' => $building['address1'],
                    'city' => $building['city'],
                    'province' => $building['province'],
                    'postal' => $building['postal'],
                    'shortname' => $room['shortname'],
                    'building_id' => $building['id'],
                    'building_name' => $building['name'],
                    'roomname' => $room['roomname'],
                    ];
            }
        } else {
            $locations["{$festival_prefix}ciniki.musicfestivals.location:{$building['rooms'][0]['id']}"] = [
                'id' => 'ciniki.musicfestivals.location:' . $building['rooms'][0]['id'],
                'object' => 'ciniki.musicfestivals.location',
                'object_id' => $building['rooms'][0]['id'],
                'name' => $building['rooms'][0]['name'],
                'permalink' => $building['permalink'],
                'address1' => $building['address1'],
                'city' => $building['city'],
                'province' => $building['province'],
                'postal' => $building['postal'],
                'shortname' => $building['rooms'][0]['shortname'],
                'building_id' => $building['id'],
                'building_name' => $building['name'],
                'roomname' => isset($building['rooms'][0]['roomname']) ? $building['rooms'][0]['roomname'] : '',
                ];
        }
    }

    return array('stat'=>'ok', 'locations'=>$locations);
}
?>
