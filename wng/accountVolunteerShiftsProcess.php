<?php
//
// Description
// -----------
// This function will check for competitors in the music festivals
//
// Arguments
// ---------
//
// Returns
// -------
//
function ciniki_musicfestivals_wng_accountVolunteerShiftsProcess(&$ciniki, $tnid, &$request, $args) {

    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQuoteList');
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'makePermalink');

    $blocks = array();

    $settings = isset($request['site']['settings']) ? $request['site']['settings'] : array();
    $date_format = 'D, M j, Y';
    $js = '';

    //
    // Load current festival
    //
/*    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'wng', 'festivalLoad');
    $rc = ciniki_musicfestivals_wng_festivalLoad($ciniki, $tnid, $request);
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'ok', 'blocks'=>[[
            'type' => 'msg', 
            'level' => 'error', 
            'content' => 'Festival is now closed',
            ]]);
       
    }
    $festival = $rc['festival'];
    */
    $festivals = $args['festivals'];
    $festival_ids[] = 0;
    foreach($festivals as $festival) {
        if( !isset($festival['volunteer']['status']) || $festival['volunteer']['status'] != 30 ) {
            continue;
        }
        $festival_ids[] = $festival['id'];
    }

    if( count($festival_ids) == 0 ) {
        return array('stat'=>'ok', 'blocks'=>[[
            'type' => 'msg', 
            'level' => 'error', 
            'content' => 'You are not currently approved for any festivals.',
            ]]);
    }

    $request['cur_uri_pos']+=1;
    $base_url = $request['ssl_domain_base_url'] . '/account/musicfestival/volunteer';
    $back = '';
    $filters = '';
    foreach(['date', 'role', 'discipline', 'location'] as $f) {
        if( isset($_GET[$f]) ) {
            $filters .= ($filters == '' ? '?' : '&') . "{$f}={$_GET[$f]}";
            $back .= ($back == '' ? '?' : '&') . "{$f}={$_GET[$f]}";
        }
    }
    $back_url = $base_url . '/shifts' . $filters;
    if( isset($_GET['back']) && $_GET['back'] == 'profile' ) {
        $back .= ($back == '' ? '?' : '&') . 'back=profile';
        $back_url = $base_url . $filters;
    }

    //
    // Load the tenant settings
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'private', 'intlSettings');
    $rc = ciniki_tenants_intlSettings($ciniki, $tnid);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $intl_timezone = $rc['settings']['intl-default-timezone'];
    
    $now = new DateTime('now', new DateTimezone($intl_timezone));
    $upcoming_shifts = [];

    foreach($festivals as $fid => $festival) {
        if( !isset($festival['volunteer']) ) {
            continue;
        }

        //
        // Check for a locations section on a page
        //
        $strsql = "SELECT sections.id, "
            . "sections.page_id "
            . "FROM ciniki_wng_sections AS sections "
            . "WHERE sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "AND sections.ref = 'ciniki.musicfestivals.locations' "
            . "AND settings like '%\"festival-id\":\"" . ciniki_core_dbQuote($ciniki, $festival['id']) . "\"%' "
            . "LIMIT 1 "
            . "";
        $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'section');
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1584', 'msg'=>'Unable to load page', 'err'=>$rc['err']));
        }
        if( isset($rc['section']) ) {
            if( isset($request['site']['pages'][$rc['section']['page_id']]) ) {
                $locations_base_url = $request['ssl_domain_base_url'] . $request['site']['pages'][$rc['section']['page_id']]['path'];
            }
        }

        //
        // Parse and check the approved roles for this volunteer
        //
        $volunteer = $festival['volunteer'];
        $roles = [];
        if( isset($volunteer['approved_roles']) ) {
            $roles = explode('::', $volunteer['approved_roles']);
        }

        $css_width_limit = ''; //'limit-width limit-width-80';

        if( count($roles) <= 0 ) {
            continue;
/*            $blocks[] = [
                'type' => 'msg',
                'level' => 'error',
                'class' => $css_width_limit,
                'content' => 'No shifts available',
                ];
            $blocks[] = [
                'type' => 'buttons',
                'class' => 'aligncenter ' . $css_width_limit,
                'items' => [
                    ['url' => $back_url, 'text' => 'Back'],
                    ],
                ]; */
//            return array('stat'=>'ok', 'blocks'=>$blocks);
        }

        //
        // Load the locations
        //
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'locationsLoad');
        $rc = ciniki_musicfestivals_locationsLoad($ciniki, $tnid, $volunteer['festival_id']);
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $locations = isset($rc['locations']) ? $rc['locations'] : array();

        //
        // Get the shifts discipline(s)
        //
        $disciplines = [];
        if( isset($festival['volunteers-discipline-format']) 
            && $festival['volunteers-discipline-format'] == 'section' 
            ) {
            $strsql = "SELECT shifts.id, "
                . "GROUP_CONCAT(DISTINCT sections.name SEPARATOR ', ') AS disciplines "
                . "FROM ciniki_musicfestival_volunteer_shifts AS shifts "
                . "INNER JOIN ciniki_musicfestival_locations AS rooms ON ("
                    . "("
                        . "(shifts.object = 'ciniki.musicfestivals.location' AND shifts.object_id = rooms.id) "
                        . "OR (shifts.object = 'ciniki.musicfestivals.building' AND shifts.object_id = rooms.building_id) "
                        . " ) "
                    . "AND rooms.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "INNER JOIN ciniki_musicfestival_schedule_divisions AS divisions ON ("
                    . "shifts.shift_date = divisions.division_date "
                    . "AND rooms.id = divisions.location_id "
                    . "AND divisions.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "INNER JOIN ciniki_musicfestival_schedule_timeslots AS timeslots ON ("
                    . "divisions.id = timeslots.sdivision_id "
                    . "AND timeslots.slot_time > shifts.start_time "
                    . "AND timeslots.slot_time < shifts.end_time "
                    . "AND timeslots.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "INNER JOIN ciniki_musicfestival_schedule_sections AS sections ON ("
                    . "divisions.ssection_id = sections.id "
                    . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "WHERE shifts.festival_id = '" . ciniki_core_dbQuote($ciniki, $volunteer['festival_id']) . "' "
                . "AND shifts.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . "GROUP BY shifts.id "
                . "ORDER BY shifts.id "
                . "";
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
            $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
                array('container'=>'shifts', 'fname'=>'id', 'fields'=>array('id', 'disciplines')),
                ));
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1479', 'msg'=>'Unable to load shifts', 'err'=>$rc['err']));
            }
            $disciplines = isset($rc['shifts']) ? $rc['shifts'] : array();
        } 
        elseif( isset($festival['volunteers-discipline-format']) 
            && $festival['volunteers-discipline-format'] == 'division' 
            ) {
            $strsql = "SELECT shifts.id, "
                . "GROUP_CONCAT(DISTINCT divisions.name SEPARATOR ', ') AS disciplines "
                . "FROM ciniki_musicfestival_volunteer_shifts AS shifts "
                . "INNER JOIN ciniki_musicfestival_locations AS rooms ON ("
                    . "("
                        . "(shifts.object = 'ciniki.musicfestivals.location' AND shifts.object_id = rooms.id) "
                        . "OR (shifts.object = 'ciniki.musicfestivals.building' AND shifts.object_id = rooms.building_id) "
                        . " ) "
                    . "AND rooms.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "INNER JOIN ciniki_musicfestival_schedule_divisions AS divisions ON ("
                    . "shifts.shift_date = divisions.division_date "
                    . "AND rooms.id = divisions.location_id "
                    . "AND divisions.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "INNER JOIN ciniki_musicfestival_schedule_timeslots AS timeslots ON ("
                    . "divisions.id = timeslots.sdivision_id "
                    . "AND timeslots.slot_time > shifts.start_time "
                    . "AND timeslots.slot_time < shifts.end_time "
                    . "AND timeslots.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "WHERE shifts.festival_id = '" . ciniki_core_dbQuote($ciniki, $volunteer['festival_id']) . "' "
                . "AND shifts.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . "GROUP BY shifts.id "
                . "ORDER BY shifts.id "
                . "";
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
            $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
                array('container'=>'shifts', 'fname'=>'id', 'fields'=>array('id', 'disciplines')),
                ));
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1630', 'msg'=>'Unable to load shifts', 'err'=>$rc['err']));
            }
            $disciplines = isset($rc['shifts']) ? $rc['shifts'] : array();
        } 
        elseif( isset($festival['volunteers-discipline-format']) 
            && $festival['volunteers-discipline-format'] == 'syllabussection' 
            ) {
            $strsql = "SELECT shifts.id, "
                . "GROUP_CONCAT(DISTINCT sections.name SEPARATOR ', ') AS disciplines "
                . "FROM ciniki_musicfestival_volunteer_shifts AS shifts "
                . "INNER JOIN ciniki_musicfestival_locations AS rooms ON ("
                    . "("
                        . "(shifts.object = 'ciniki.musicfestivals.location' AND shifts.object_id = rooms.id) "
                        . "OR (shifts.object = 'ciniki.musicfestivals.building' AND shifts.object_id = rooms.building_id) "
                        . " ) "
                    . "AND rooms.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "INNER JOIN ciniki_musicfestival_schedule_divisions AS divisions ON ("
                    . "shifts.shift_date = divisions.division_date "
                    . "AND rooms.id = divisions.location_id "
                    . "AND divisions.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "INNER JOIN ciniki_musicfestival_schedule_timeslots AS timeslots ON ("
                    . "divisions.id = timeslots.sdivision_id "
                    . "AND timeslots.slot_time > shifts.start_time "
                    . "AND timeslots.slot_time < shifts.end_time "
                    . "AND timeslots.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_registrations AS registrations ON ("
                    . "timeslots.id = registrations.timeslot_id "
                    . "AND registrations.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_classes AS classes ON ("
                    . "registrations.class_id = classes.id "
                    . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_categories AS categories ON ("
                    . "classes.category_id = categories.id "
                    . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_sections AS sections ON ("
                    . "categories.section_id = sections.id "
                    . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . ") "
                . "WHERE shifts.festival_id = '" . ciniki_core_dbQuote($ciniki, $volunteer['festival_id']) . "' "
                . "AND shifts.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . "GROUP BY shifts.id "
                . "ORDER BY shifts.id "
                . "";
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
            $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
                array('container'=>'shifts', 'fname'=>'id', 'fields'=>array('id', 'disciplines')),
                ));
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1631', 'msg'=>'Unable to load shifts', 'err'=>$rc['err']));
            }
            $disciplines = isset($rc['shifts']) ? $rc['shifts'] : array();
        }

        //
        // Get the shifts for the approved roles
        //
        $strsql = "SELECT shifts.id, "
            . "shifts.uuid, "
            . "shifts.shift_date, "
            . "shifts.shift_date AS shift_date_text, "
            . "TIME_FORMAT(shifts.start_time, '%l:%i %p') as start_time, "
            . "TIME_FORMAT(shifts.end_time, '%l:%i %p') AS end_time, "
            . "TIME_FORMAT(shifts.start_time, '%H%i') as sort_start_time, "
            . "TIME_FORMAT(shifts.end_time, '%H%i') as sort_end_time, "
            . "shifts.object, "
            . "shifts.object_id, "
            . "shifts.role, "
            . "shifts.min_volunteers, "
            . "shifts.max_volunteers, "
            . "shifts.notes AS shift_notes, "
            . "IFNULL(assigned.id, 0) AS assignment_id, "
            . "COUNT(assigned.volunteer_id) AS num_volunteers "
            . "FROM ciniki_musicfestival_volunteer_shifts AS shifts "
            . "LEFT JOIN ciniki_musicfestival_volunteer_assignments AS assigned ON ("
                . "shifts.id = assigned.shift_id "
                . "AND assigned.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
    //        . "LEFT JOIN ciniki_musicfestival_volunteers AS volunteers ON ("
    //            . "assigned.volunteer_id = volunteers.id "
    //            . "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
    //            . ") "
            . "WHERE shifts.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
            . "AND shifts.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "AND shifts.role IN (" . ciniki_core_dbQuoteList($ciniki, $roles) . ") "
            . "AND (shifts.flags&0x01) = 0x01 " // Online signups
            . "AND shifts.shift_date >= '" . ciniki_core_dbQuote($ciniki, $now->format('Y-m-d')) . "' "
            . "GROUP BY shifts.id "
            . "ORDER BY shifts.shift_date, shifts.role, shifts.object, shifts.object_id, assigned.volunteer_id "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
        $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
    //        array('container'=>'dates', 'fname'=>'shift_date', 
    //            'fields'=>array('shift_date', 'shift_date_text'),
    //            'utctotz'=>array('shift_date_text'=>array('timezone'=>'UTC', 'format'=>$date_format)),
    //            ),
    //        array('container'=>'roles', 'fname'=>'role', 
    //            'fields'=>array('name'=>'role'),
    //            ),
            array('container'=>'shifts', 'fname'=>'uuid', 
                'fields'=>array('id', 'uuid', 'shift_date', 'shift_date_text', 'start_time', 'end_time', 
                    'assignment_id',
                    'sort_start_time', 'sort_end_time', 
                    'object', 'object_id', 'role', 
                    'min_volunteers', 'max_volunteers', 'shift_notes', 'num_volunteers',
                    ),
                'utctotz'=>array('shift_date_text'=>array('timezone'=>'UTC', 'format'=>$date_format)),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1260', 'msg'=>'Unable to load shifts', 'err'=>$rc['err']));
        }
        if( isset($rc['shifts']) ) {
            foreach($rc['shifts'] as $shift) {
                $shift['festival_id'] = $festival['id'];
                $dt = new DateTime($shift['shift_date'] . ' ' . $shift['start_time'], new DateTimezone($intl_timezone));
                $shift['timestamp'] = $dt->format('U');
                $shift['shift_times_text'] = $shift['start_time'] . ' - ' . $shift['end_time'];
                $upcoming_shifts[] = $shift;
            }
        }
//        $upcoming_shifts = isset($rc['shifts']) ? $rc['shifts'] : array();
    }

    uasort($upcoming_shifts, function($a, $b) {
        if( $a['timestamp'] == $b['timestamp'] ) {
            return 0;
        }
        return $a['timestamp'] < $b['timestamp'] ? -1 : 1;
        });

    if( count($upcoming_shifts) == 0 ) {
        $blocks[] = [
            'type' => 'msg',
            'level' => 'error',
            'class' => $css_width_limit,
            'content' => "No upcoming volunteer shifts",
            ];
        $blocks[] = [
            'type' => 'buttons',
            'class' => 'aligncenter ' . $css_width_limit,
            'items' => [
                ['url' => $base_url, 'text' => 'Back'],
                ],
            ];
        return array('stat'=>'ok', 'blocks'=>$blocks);
    }

    //
    // Filter the upcoming shifts
    //
    $fields = [];
    $available_dates = [];
    $available_locations = [];
    $available_disciplines = [];
    $available_roles = [];
    $filtered_shifts = [];

    foreach($upcoming_shifts as $shift) {
        //
        // Filter out unwanted shifts
        //
        if( !isset($festivals[$shift['festival_id']]) ) {
            continue;
        }
        $festival = $festivals[$shift['festival_id']];

        if( !isset($available_roles[$shift['role']]) ) {
            $available_roles[$shift['role']] = [
                'id' => $shift['role'],
                'name' => $shift['role'],
                ];
        }
        if( !isset($available_dates[$shift['shift_date']]) ) {
            $available_dates[$shift['shift_date']] = [
                'id' => $shift['shift_date'],
                'name' => $shift['shift_date_text'],
                ];
        }
        if( isset($disciplines[$shift['id']]['disciplines']) ) {
            $shift['disciplines'] = $disciplines[$shift['id']]['disciplines'];
            $m = explode(', ', $shift['disciplines']);
            foreach($m as $d) {
                if( !isset($available_disciplines[$d]) ) {
                    $available_disciplines[$d] = [
                        'id' => $d,
                        'name' => $d,
                        ];
                }
            }
        }
        if( isset($locations["{$shift['object']}:{$shift['object_id']}"]) ) {   
            $shift['location'] = $locations["{$shift['object']}:{$shift['object_id']}"]['name'];
            if( !isset($available_locations[$shift['location']]) ) {
                $available_locations[$shift['location']] = [
                    'id' => $shift['location'],
                    'name' => $shift['location'],
                    ];
            }
        }
        if( isset($_GET['role']) && $_GET['role'] != '' && isset($shift['role'])
            && $_GET['role'] != $shift['role'] 
            ) {
            continue;
        } 
        if( isset($_GET['date']) && $_GET['date'] != '' && isset($shift['shift_date'])
            && $_GET['date'] != $shift['shift_date'] 
            ) {
            continue;
        }
        if( isset($_GET['location']) && $_GET['location'] != '' 
            && (!isset($shift['location']) || $_GET['location'] != $shift['location'])
            ) {
            continue;
        }
        if( isset($_GET['discipline']) && $_GET['discipline'] != '' 
            && (!isset($shift['disciplines']) || !str_contains($shift['disciplines'], $_GET['discipline']))
            ) {
            continue;
        } 
        
        //
        // Setup shift buttons
        //
        $shift['buttons'] = '';
        $shift['status'] = '';
        if( isset($festival['volunteer']['shifts'][$shift['id']]) ) {
            $shift['assigned'] = 'yes';
            if( $festival['volunteer']['shifts'][$shift['id']]['assignment_status'] == 30 ) {
                $shift['status'] .= "Your Shift";
            } else {
                $shift['status'] .= "Request Pending";
            }
            $shift['buttons'] .= "<a class='button' href='{$base_url}/shifts/{$shift['uuid']}{$filters}'>Open</a>";
        } elseif( $shift['num_volunteers'] >= $shift['max_volunteers'] ) {
            $shift['status'] .= "Filled";
            $shift['buttons'] .= "<a class='button' href='{$base_url}/shifts/{$shift['uuid']}{$filters}'>View</a>";
        } else {
            $shift['buttons'] .= "<a class='button' href='{$base_url}/shifts/{$shift['uuid']}{$filters}'>Open</a>";
        }

        if( isset($request['uri_split'][($request['cur_uri_pos']+1)]) 
            && $shift['uuid'] == $request['uri_split'][($request['cur_uri_pos']+1)]
            ) {
            $selected_shift = $shift;
        }

        $filtered_shifts[] = $shift;
    }

    //
    // Sort the arrays
    //
    uasort($available_locations, function($a, $b) {
        return strcasecmp($a['name'], $b['name']);
        });
    uasort($available_disciplines, function($a, $b) {
        return strcasecmp($a['name'], $b['name']);
        });
    uasort($available_roles, function($a, $b) {
        return strcasecmp($a['name'], $b['name']);
        });

    //
    // Build the filtering form fields
    //
    $js .= "function updateFilter(){"
        . "var qs='';";
    if( count($available_dates) > 0 ) {
        $fields['date'] = [
            'id' => 'date',
            'ftype' => 'select',
            'flex-basis' => '25%',
            'label' => 'Date',
            'blank' => 'yes',
            'blank-label' => 'All',
            'options' => $available_dates,
            'onchange' => 'updateFilter();',
            'value' => isset($_GET['date']) ? $_GET['date'] : '',
            ];
        $js .= "qs+=(qs!=''?'&':'')+'date='+C.gE('f-date').value;";
    }
    if( count($available_disciplines) > 0 ) {
        $fields['discipline'] = [
            'id' => 'discipline',
            'ftype' => 'select',
            'label' => 'Discipline',
            'flex-basis' => '25%',
            'blank' => 'yes',
            'blank-label' => 'All',
            'options' => $available_disciplines,
            'onchange' => 'updateFilter();',
            'value' => isset($_GET['discipline']) ? $_GET['discipline'] : '',
            ];
        $js .= "qs+=(qs!=''?'&':'')+'discipline='+C.gE('f-discipline').value;";
    }
    if( count($available_locations) > 0 ) {
        $fields['location'] = [
            'id' => 'location',
            'ftype' => 'select',
            'label' => 'Location',
            'flex-basis' => '25%',
            'blank' => 'yes',
            'blank-label' => 'All',
            'options' => $available_locations,
            'onchange' => 'updateFilter();',
            'value' => isset($_GET['location']) ? $_GET['location'] : '',
            ];
        $js .= "qs+=(qs!=''?'&':'')+'location='+C.gE('f-location').value;";
    }
    if( count($available_roles) > 0 ) {
        $fields['role'] = [
            'id' => 'role',
            'ftype' => 'select',
            'flex-basis' => '25%',
            'label' => 'Role',
            'blank' => 'yes',
            'blank-label' => 'All',
            'options' => $available_roles,
            'onchange' => 'updateFilter();',
            'value' => isset($_GET['role']) ? $_GET['role'] : '',
            ];
        $js .= "qs+=(qs!=''?'&':'')+'role='+C.gE('f-role').value;";
    }
    $js .= "window.location.search='?'+qs;"
        . "}";

    //
    // Display the selected shift
    //
    if( isset($selected_shift) && isset($festivals[$selected_shift['festival_id']]) ) {
        $shift = $selected_shift;
        $festival = $festivals[$shift['festival_id']];
        $volunteer = $festival['volunteer'];

        $action = 'view';
        if( isset($request['uri_split'][($request['cur_uri_pos']+2)]) ) {
            $action = $request['uri_split'][($request['cur_uri_pos']+2)];
        }
        if( isset($request['uri_split'][($request['cur_uri_pos']+3)]) ) {
            $confirm = $request['uri_split'][($request['cur_uri_pos']+3)];
        }

        $content = "<b>Date</b>: {$shift['shift_date_text']}<br/>"
            . "<b>Times</b>: {$shift['start_time']} - {$shift['end_time']}<br/>";
        if( isset($shift['location']) ) {
            $content .= "<b>Location</b>: {$shift['location']}<br/>";
            if( isset($shift['address']) && $shift['address'] != '' ) {
                $content .= "<b>Address</b>: {$shift['address']}<br/>";
            }
        }
        $content .= "<b>Role</b>: {$shift['role']}<br/>";
        if( isset($shift['disciplines']) && $shift['disciplines'] != '' ) {
            $content .= "<b>Disciplines</b>: {$shift['disciplines']}<br/>";
        }
        if( isset($shift['shift_notes']) && $shift['shift_notes'] != '' ) {
            $content .= preg_replace("/\n/", '', $shift['shift_notes']) . "<br/>";
        }
        $alert_email_content = $content;
        if( isset($shift['festival']["volunteers-role-{$shift['role']}-description"]) 
            && $shift['festival']["volunteers-role-{$shift['role']}-description"] != '' ) {
            $content .= preg_replace("/\n/", '', $shift['festival']["volunteers-role-{$shift['role']}-description"]);
        }
        $blocks[] = [
            'type' => 'text',
            'title' => 'Volunteer Shift',
            'class' => $css_width_limit,
            'content' => $content,
            ];
        $buttons = [];
        // Cancelling a shift
        if( isset($festival['volunteer']['shifts'][$shift['id']]) 
            && isset($action) && $action == 'cancel' && isset($confirm) && $confirm == 'confirm' 
            ) {
            //
            // Delete any assignment notifications
            //
            $strsql = "SELECT notifications.id, "
                . "notifications.uuid "
                . "FROM ciniki_musicfestival_volunteer_notifications AS notifications "
                . "WHERE notifications.assignment_id = '" . ciniki_core_dbQuote($ciniki, $shift['assignment_id']) . "' "
                . "AND notifications.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . "";
            $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'notification');
            if( $rc['stat'] != 'ok' ) {
                ciniki_core_dbTransactionRollback($ciniki, 'ciniki.musicfestivals');
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1475', 'msg'=>'Unable to load notification', 'err'=>$rc['err']));
            }
            $notifications = isset($rc['rows']) ? $rc['rows'] : array();
            foreach($notifications as $notification) {
                ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'objectDelete');
                $rc = ciniki_core_objectDelete($ciniki, $tnid, 'ciniki.musicfestivals.volunteernotification', $notification['id'], $notification['uuid'], 0x04);
                if( $rc['stat'] != 'ok' ) {
                    ciniki_core_dbTransactionRollback($ciniki, 'ciniki.musicfestivals');
                    return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1476', 'msg'=>'Unable to remove notification', 'err'=>$rc['err']));
                }
            }
            //
            // Delete the assignment
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'objectDelete');
            $rc = ciniki_core_objectDelete($ciniki, $tnid, 'ciniki.musicfestivals.volunteerassignment', $shift['assignment_id'], null, 0x04);
            if( $rc['stat'] != 'ok' ) {
                $blocks[] = [
                    'type' => 'msg',
                    'level' => 'error',
                    'class' => $css_width_limit,
                    'content' => "We are unable to cancel your shift, please contact us for help.",
                    ];
            } else {
                if( isset($festival['volunteers-cancel-notify-emails']) && $festival['volunteers-cancel-notify-emails'] != '' ) {
                    $emails = explode(',', $festival['volunteers-cancel-notify-emails']);

                    //
                    // Get the customer details
                    //
                    ciniki_core_loadMethod($ciniki, 'ciniki', 'customers', 'hooks', 'customerDetails2');
                    $rc = ciniki_customers_hooks_customerDetails2($ciniki, $tnid, [
                        'customer_id' => $volunteer['customer_id'],
                        'phones' => 'yes',
                        'emails' => 'yes',
                        ]);
                    if( $rc['stat'] == 'ok' && isset($rc['details']) ) {
                        $alert_email_content .= '<br/>';
                        foreach($rc['details'] as $detail) {
                            $alert_email_content .= "<b>{$detail['label']}</b>: {$detail['value']}<br/>";
                        }
                    }

                    foreach($emails as $email) {
                        $email = trim($email);
                        ciniki_core_loadMethod($ciniki, 'ciniki', 'mail', 'hooks', 'addMessage');
                        $rc = ciniki_mail_hooks_addMessage($ciniki, $tnid, array(
                            'object' => 'ciniki.musicfestivals.volunteershift',
                            'object_id' => $shift['id'],
                            'subject' => 'Volunteer Cancelled - ' . $volunteer['name'] . ' - ' . $shift['shift_date_text'] . ' - ' . $shift['start_time'],
                            'html_content' => $alert_email_content,
                            'customer_email' => $email,
                            ));
                        if( $rc['stat'] != 'ok' ) {
                            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1234', 'msg'=>'Unable to email change request', 'err'=>$rc['err']));
                        } else {
                            $ciniki['emailqueue'][] = array('mail_id' => $rc['id'], 'tnid'=>$tnid);
                        }
                    }
                }
                $blocks[] = [
                    'type' => 'msg',
                    'level' => 'success',
                    'class' => $css_width_limit,
                    'content' => "Your shift has been cancelled.",
                    ];
            }
            $buttons = [['url' => "{$back_url}", 'text' => 'Back']];
        }
        // Confirm a cancellation
        elseif( isset($festival['volunteer']['shifts'][$shift['id']]) && isset($action) && $action == 'cancel' ) {
            $blocks[] = [
                'type' => 'msg',
                'level' => 'error',
                'class' => $css_width_limit,
                'content' => "Are you sure you want to cancel your shift?",
                ];
            $buttons[] = ['url' => "{$base_url}/shifts/{$selected_shift['uuid']}{$back}", 'text' => 'Back'];
            $buttons[] = ['url' => "{$base_url}/shifts/{$selected_shift['uuid']}/cancel/confirm{$back}", 'text' => 'Yes, cancel my shift'];
        }
        // Already signed up for this shift
        elseif( isset($festival['volunteer']['shifts'][$shift['id']]) ) {
            if( $festival['volunteer']['shifts'][$shift['id']]['assignment_status'] == 30 ) {
                $blocks[] = [
                    'type' => 'msg',
                    'level' => 'success',
                    'class' => $css_width_limit,
                    'content' => "You are signed up for this shift.",
                    ];
            } else {
                $blocks[] = [
                    'type' => 'msg',
                    'level' => 'success',
                    'class' => $css_width_limit,
                    'content' => "Thank you for requesting this shift, we will email when with confirmation.",
                    ];
            }
            $buttons = [['url' => "{$back_url}", 'text' => 'Back']];
            if( isset($festival['volunteers-account-cancel']) && $festival['volunteers-account-cancel'] == 'yes' ) {
                $buttons[] = ['url' => "{$base_url}/shifts/{$selected_shift['uuid']}/cancel{$back}", 'text' => 'Cancel my shift'];
            }
        } 
        // Shift is full
        elseif( $shift['num_volunteers'] >= $shift['max_volunteers'] ) {
            $blocks[] = [
                'type' => 'msg',
                'level' => 'warning',
                'class' => $css_width_limit,
                'content' => "This shift is full",
                ];
            $buttons = [
                ['url' => "{$back_url}", 'text' => 'Back'],
                ];
        } 
        // Shift has open spots
        elseif( isset($action) && $action == 'signup' && isset($confirm) && $confirm == 'confirm' ) {
            //
            // Check for volunteer scheduling conflict
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'volunteerConflictCheck');
            $rc = ciniki_musicfestivals_volunteerConflictCheck($ciniki, $tnid, [
                'volunteer_id' => $volunteer['id'],
                'shift_id' => $shift['id'],
                'festival' => $festival,
                ]);
            if( $rc['stat'] != 'ok' ) {
                $blocks[] = [
                    'type' => 'msg',
                    'level' => 'error',
                    'class' => $css_width_limit,
                    'content' => "You have a conflict with another shift."
                    ];
                $buttons = [['url' => "{$back_url}", 'text' => 'Back']];
            } else {
                ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'objectAdd');
                $rc = ciniki_core_objectAdd($ciniki, $tnid, 'ciniki.musicfestivals.volunteerassignment', [
                    'festival_id' => $volunteer['festival_id'],
                    'shift_id' => $shift['id'],
                    'volunteer_id' => $volunteer['id'],
                    'status' => (isset($festival['volunteers-shift-signup-review']) && $festival['volunteers-shift-signup-review'] == 'no' ? 30 : 10),
                    ], 0x04);
                if( $rc['stat'] != 'ok' ) {
                    $blocks[] = [
                        'type' => 'msg',
                        'level' => 'error',
                        'class' => $css_width_limit,
                        'content' => "Unable to signup for shift, please contact us for help."
                        ];
                    return array('stat'=>'ok', 'blocks'=>$blocks);
                }
                $assignment_id = $rc['id'];
                if( isset($festival['volunteers-shift-signup-review']) && $festival['volunteers-shift-signup-review'] == 'no' ) {
                    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'volunteerEmail');
                    $rc = ciniki_musicfestivals_volunteerEmail($ciniki, $tnid, [
                        'assignment_id' => $assignment_id,
                        'template' => 'volunteers-email-shift-assigned',
                        ]);
                    if( $rc['stat'] != 'ok' ) {
                        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1384', 'msg'=>'Unable to email volunteer', 'err'=>$rc['err']));
                    }
                }
                $blocks[] = [
                    'type' => 'msg',
                    'level' => 'success',
                    'class' => $css_width_limit,
                    'content' => "Thank you for requesting this shift, we will email with your confirmation.",
                    ];
                $buttons = [['url' => "{$back_url}", 'text' => 'Back']];
            } 
        }
        elseif( isset($action) && $action == 'signup' ) {
            $blocks[] = [
                'type' => 'msg',
                'level' => 'warning',
                'class' => $css_width_limit,
                'content' => "Please confirm you would like to sign up for this shift.",
                ];
            
            $buttons = [
                ['url' => "{$base_url}/shifts/{$selected_shift['uuid']}{$back}", 'text' => 'Cancel'],
                ['url' => "{$base_url}/shifts/{$selected_shift['uuid']}/signup/confirm{$filters}", 'text' => 'Confirm'],
                ];
        }
        else {
            $buttons = [
                ['url' => "{$back_url}", 'text' => 'Back'],
                ['url' => "{$base_url}/shifts/{$selected_shift['uuid']}/signup{$filters}", 'text' => 'Request Shift'],
                ];
        }
        $blocks[] = [
            'type' => 'buttons',
            'class' => 'aligncenter ' . $css_width_limit,
            'items' => $buttons,
            ];

    } 
    //
    // Display the filter form and list
    //
    else {
        //
        // Display the filtering form
        //
        $blocks[] = [
            'type' => 'form',
            'title' => 'Shift Filter',
            'submit-hide' => 'yes',
            'class' => 'volunteer-shift-filter',
            'fields' => $fields,
            'js' => $js,
            ];
        if( count($filtered_shifts) == 0 ) {
            //
            // Display the error
            //
            $blocks[] = [
                'type' => 'msg',
                'level' => 'error',
                'class' => $css_width_limit,
                'content' => "No available volunteer shifts",
                ];
        } 
        else {
            $columns = [
                ['label' => 'Date', 'field' => 'shift_date_text'],
                ['label' => 'Time', 'field' => 'shift_times_text'],
                ['label' => 'Location', 'field' => 'location'],
                ];
            if( count($disciplines) > 0 ) {
                $columns[] = ['label' => 'Discipline', 'field' => 'disciplines'];
            }
            $columns[] = ['label' => 'Role', 'field' => 'role'];
            $columns[] = ['label' => '', 'class' => '', 'field' => 'status'];
            $columns[] = ['label' => '', 'class' => 'alignright buttons', 'field' => 'buttons'];
            $blocks[] = [
                'type' => 'table',
                'title' => 'Upcoming Shifts',
                'class' => $css_width_limit . ' fold-at-40',
                'columns' => $columns,
                'rows' => $filtered_shifts,
                ];
            
        }
    }

    return array('stat'=>'ok', 'blocks'=>$blocks);
}
?>
