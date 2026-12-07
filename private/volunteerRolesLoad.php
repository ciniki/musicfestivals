<?php
//
// Description
// -----------
// This method returns the list of roles for a festival, volunteers and shifts. It combines
// the configured list and adds any extras that have been added.
//
// Arguments
// ---------
// 
// Returns
// -------
//
function ciniki_musicfestivals_volunteerRolesLoad($ciniki, $tnid, $args) {

    //
    // Load the festival
    //
    if( isset($args['festival_id']) && $args['festival_id'] > 0 ) {
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'festivalLoad');
        $rc = ciniki_musicfestivals_festivalLoad($ciniki, $tnid, $args['festival_id']);
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $festival = $rc['festival'];
    }
    elseif( isset($args['festival']) ) {
        $festival = $args['festival'];
    } 
    else {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1245', 'msg'=>'No festival specified'));
    }

    $roles = [];
    if( isset($festival['volunteers-roles']) && $festival['volunteers-roles'] != '' ) {
        $names = preg_split('/\s*,\s*/', trim($festival['volunteers-roles']));
        foreach($names as $name) {
            $roles[$name] = ['id'=>$name, 'name'=>$name, 'num_volunteers'=>0];
        }
    }

    //
    // Get the list of approved roles from tags
    //
    if( isset($args['tags']) && $args['tags'] != null ) {
        $tags = $args['tags'];
    } else {
        $strsql = "SELECT tags.tag_name, COUNT(tags.volunteer_id) AS num_volunteers "
            . "FROM ciniki_musicfestival_volunteer_tags AS tags "
            . "INNER JOIN ciniki_musicfestival_volunteers AS volunteers ON ("
                . "tags.volunteer_id = volunteers.id "
                . "AND volunteers.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
                . "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "WHERE tags.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "AND tags.tag_type = 50 "
            . "GROUP BY tags.tag_name "
            . "ORDER BY tags.tag_name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'tags', 'fname'=>'tag_name', 'fields'=>array('id'=>'tag_name', 'name'=>'tag_name', 'num_volunteers')),
            ));
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $tags = isset($rc['tags']) ? $rc['tags'] : array();
    }

    foreach($tags as $role) {
        if( isset($roles[$role['id']]) ) {
            $roles[$role['id']]['num_volunteers'] = $role['num_volunteers'];
        }
        else {
            $roles[$role['id']] = $role;
        }
        if( isset($args['num']) && $args['num'] == 'yes' && $role['num_volunteers'] > 0 ) {
            $roles[$role['id']]['name'] .= ' (' . $role['num_volunteers'] . ')';
        }
    }

    //
    // Get the number of volunteers for each role , 
    // if no rows found, then return empty array
    //
/*    $strsql = "SELECT DISTINCT role AS value "
        . "FROM ciniki_musicfestival_volunteer_shifts "
        . "WHERE tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "AND festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
        . "ORDER BY role "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
    $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'results', 'fname'=>'value', 'fields'=>array('value')),
        ));
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    if( isset($rc['results']) ) {
        foreach($rc['results'] as $row) {
            if( !in_array($row['value'], $roles) ) {
                $roles[] = $row['value'];
            }
        }
    } */

    uasort($roles, function($a, $b) {
        return strcasecmp($a['name'], $b['name']);
        }); 
    
    // **Note** The total cannot be added to All as volunteers can be in multiple roles
    array_unshift($roles, ['id'=>'All', 'name'=>'All']);

    return array('stat'=>'ok', 'roles'=>array_values($roles));
}
?>
