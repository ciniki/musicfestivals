<?php
//
// Description
// ===========
// This method will return the volunteer info for a festival
//
// Arguments
// ---------
// api_key:
// auth_token:
// tnid:         The ID of the tenant the festival is attached to.
// festival_id:          The ID of the festival to get the details for.
//
// Returns
// -------
//
function ciniki_musicfestivals_volunteers($ciniki) {

    //
    // Find all the required and optional arguments
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'prepareArgs');
    $rc = ciniki_core_prepareArgs($ciniki, 'no', array(
        'tnid'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Tenant'),
        'festival_id'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Festival'),
        'volunteers'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Volunteers'),
        'volunteer_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Volunteer'),
        'schedule'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Schedule'),
        'ssection_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Schedule Section'),
        'sdivision_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Schedule Division'),
        'status'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Status'),
        'shifts'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Shifts'),
        'assignments'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Assignments'),
        'shift_dates'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Shift Dates'),
        'shift_date'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Shift Date'),
        'locations'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Locations'),
        'location'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Location'),
        'statuses'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'statuses'),
        'roles'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Roles'),
        'role'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Role'),
        'days'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Days'),
        'day'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Day'),
        'times'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Times'),
        'time'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Time'),
        'skills'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Skills'),
        'skill'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Skill'),
        'disciplines'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Disciplines'),
        'discipline'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Discipline'),
        'user_tags'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Tags'),
        'user_tag'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Tag'),
        'pending'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Pending'),
        'declined'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Declined'),
        'resourcecategory'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Resource Category'),
        'resourcecategories'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Resource Categories'),
        'stats'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Statistics'),
        'output'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Output'),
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
    $rc = ciniki_musicfestivals_checkAccess($ciniki, $args['tnid'], 'ciniki.musicfestivals.volunteers');
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }

    //
    // Load maps
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'maps');
    $rc = ciniki_musicfestivals_maps($ciniki);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $maps = $rc['maps'];

    //
    // Load tenant settings
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'private', 'intlSettings');
    $rc = ciniki_tenants_intlSettings($ciniki, $args['tnid']);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $intl_timezone = $rc['settings']['intl-default-timezone'];

    $date_format = 'D, M j, Y';

    $now = new DateTime('now', new DateTimezone($intl_timezone));

    //
    // Load the festival
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'festivalLoad');
    $rc = ciniki_musicfestivals_festivalLoad($ciniki, $args['tnid'], $args['festival_id']);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    if( !isset($rc['festival']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1404', 'msg'=>'No festival specified'));
    }
    $festival = $rc['festival'];

    $rsp = array('stat'=>'ok', 'festival'=>$festival);

    //
    // Check for other current festivals
    //
    $strsql = "SELECT COUNT(*) AS num_current "
        . "FROM ciniki_musicfestivals "
        . "WHERE status = 30 "
        . "AND tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbSingleCount');
    $rc = ciniki_core_dbSingleCount($ciniki, $strsql, 'ciniki.musicfestivals', 'num');
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.768', 'msg'=>'Unable to load get the number of festivals', 'err'=>$rc['err']));
    }
    $rsp['num_current_festivals'] = isset($rc['num']) ? $rc['num'] : '';

    //
    // Load the locations
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'locationsLoad');
    $rc = ciniki_musicfestivals_locationsLoad($ciniki, $args['tnid'], $args['festival_id']);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $locations = isset($rc['locations']) ? $rc['locations'] : array();

    //
    // Check if location specified
    //
    if( isset($args['location']) && $args['location'] != '' 
        && preg_match("/^(.*):(.*)$/", $args['location'], $m)
        ) {
        $args['object'] = $m[1];
        $args['object_id'] = $m[2];
    }

    $room_ids = [];
    if( isset($args['object']) && $args['object'] == 'ciniki.musicfestivals.building' ) {
        foreach($locations as $location) {
            if( $location['object'] == 'ciniki.musicfestivals.location' 
                && $location['building_id'] == $args['object_id']
                ) {
                $room_ids[] = $location['object_id'];
            }
        }
    }

    if( isset($args['stats']) && $args['stats'] == 'yes' ) {
        $rsp['stats_overview'] = [
            'active_volunteers' => ['label' => 'Active Volunteers', 'value'=>0],
            'approved_volunteers' => ['label' => 'Approved Volunteers', 'value'=>0],
            'total_hours' => ['label' => 'Total Hours', 'value'=>'', 'minutes'=>0],
            'total_shifts' => ['label' => 'Total Shifts', 'value'=>0],
            ];
    }

    //
    // Prepare filters
    //
    $tags_strsql = '';
    if( isset($args['volunteers']) && ($args['volunteers'] == 'yes' || $args['volunteers'] == 'basic') ) {
        if( isset($args['role']) && $args['role'] != '' && $args['role'] != 'all' && $args['role'] != 'All' ) {
            $tags_strsql .= "INNER JOIN ciniki_musicfestival_volunteer_tags AS roles ON ("
                . "volunteers.id = roles.volunteer_id "
                . "AND roles.tag_type = 50 "    // Approved Roles
                . "AND roles.tag_name = '" . ciniki_core_dbQuote($ciniki, $args['role']) . "' "
                . "AND roles.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
        if( isset($args['day']) && $args['day'] != '' && $args['day'] != 'all' && $args['day'] != 'All' ) {
            $tags_strsql .= "INNER JOIN ciniki_musicfestival_volunteer_tags AS days ON ("
                . "volunteers.id = days.volunteer_id "
                . "AND days.tag_type = 10 "
                . "AND days.tag_name = '" . ciniki_core_dbQuote($ciniki, $args['day']) . "' "
                . "AND days.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
        if( isset($args['time']) && $args['time'] != '' && $args['time'] != 'all' && $args['time'] != 'All' ) {
            $tags_strsql .= "INNER JOIN ciniki_musicfestival_volunteer_tags AS times ON ("
                . "volunteers.id = times.volunteer_id "
                . "AND times.tag_type = 20 "
                . "AND times.tag_name = '" . ciniki_core_dbQuote($ciniki, $args['time']) . "' "
                . "AND times.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
        if( isset($args['skill']) && $args['skill'] != '' && $args['skill'] != 'all' && $args['skill'] != 'All' ) {
            $tags_strsql .= "INNER JOIN ciniki_musicfestival_volunteer_tags AS skills ON ("
                . "volunteers.id = skills.volunteer_id "
                . "AND skills.tag_type = 30 "
                . "AND skills.tag_name = '" . ciniki_core_dbQuote($ciniki, $args['skill']) . "' "
                . "AND skills.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
        if( isset($args['discipline']) && $args['discipline'] != '' && $args['discipline'] != 'all' && $args['discipline'] != 'All' ) {
            $tags_strsql .= "INNER JOIN ciniki_musicfestival_volunteer_tags AS disciplines ON ("
                . "volunteers.id = disciplines.volunteer_id "
                . "AND disciplines.tag_type = 35 "    
                . "AND disciplines.tag_name = '" . ciniki_core_dbQuote($ciniki, $args['discipline']) . "' "
                . "AND disciplines.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
        if( isset($args['user_tag']) && $args['user_tag'] != '' && $args['user_tag'] != 'all' && $args['user_tag'] != 'All' ) {
            $tags_strsql .= "INNER JOIN ciniki_musicfestival_volunteer_tags AS user_tags ON ("
                . "volunteers.id = user_tags.volunteer_id "
                . "AND user_tags.tag_type = 70 "    // User Tags
                . "AND user_tags.tag_name = '" . ciniki_core_dbQuote($ciniki, $args['user_tag']) . "' "
                . "AND user_tags.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
    }

    //
    // Load volunteers
    //
    if( (isset($args['volunteers']) && $args['volunteers'] == 'yes') 
        || (isset($args['stats']) && $args['stats'] == 'yes') 
        ) {
        //
        // Get the list of volunteers
        //
        $strsql = "SELECT volunteers.id, "
            . "volunteers.status, "
            . "volunteers.status AS status_text, "
            . "volunteers.customer_id, "
            . "customers.display_name AS customer_name, "
            . "IF((customers.flags&0x0100)=0x0100, 'Yes', '') AS crc_checked, "
            . "customers.crc_expiry_date, "
            . "IF(volunteers.shortname <> '', volunteers.shortname, customers.display_name) AS display_name, ";
        if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x010000) ) {
            $strsql .= "IFNULL(members.name, '') AS member_name, ";
        } else {
            $strsql .= "'' AS member_name, ";
        }
        $strsql .= "shifts.id AS shift_id, "
            . "shifts.shift_date, "
            . "TIME_TO_SEC(shifts.start_time) AS start_seconds, "
            . "TIME_TO_SEC(shifts.end_time) AS end_seconds "
            . "FROM ciniki_musicfestival_volunteers AS volunteers "
            . "LEFT JOIN ciniki_customers AS customers ON ("
                . "volunteers.customer_id = customers.id "
                . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x010000) ) {
            $strsql .= "LEFT JOIN ciniki_musicfestivals_members AS members ON ("
                    . "volunteers.local_festival_id = members.id "
                    . "AND members.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
        $strsql .= $tags_strsql;
        $strsql .= "LEFT JOIN ciniki_musicfestival_volunteer_assignments AS assignments USE INDEX (festival_id) ON ("
                . "volunteers.id = assignments.volunteer_id "
                . "AND assignments.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_volunteer_shifts AS shifts ON ("
                . "assignments.shift_id = shifts.id "
                . "AND shifts.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "WHERE volunteers.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' ";
        if( isset($args['status']) && $args['status'] != '' && $args['status'] != '0' && is_numeric($args['status'])) {
            $strsql .= "AND volunteers.status = '" . ciniki_core_dbQuote($ciniki, $args['status']) . "' ";
//        } else {
//            $strsql .= "AND volunteers.status < 80 ";
        }
        $strsql .= "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' ";
        if( isset($args['pending']) && $args['pending'] == 'yes' ) {
            $strsql .= "AND volunteers.status = 10 ";
        }
        $strsql .= "ORDER BY customer_name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'volunteers', 'fname'=>'id', 
                'fields'=>array('id', 'status', 'status_text', 'customer_id', 'display_name', 'customer_name',
                    'member_name', 'crc_checked', 'crc_expiry_date'),
                'maps'=>array('status_text'=>$maps['volunteer']['status']),
                'dtformat'=>array('crc_expiry_date'=>$date_format),
                ),
            array('container'=>'shifts', 'fname'=>'shift_id', 
                'fields'=>array('id'=>'shift_id', 'shift_date', 'start_seconds', 'end_seconds'),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1144', 'msg'=>'Unable to load volunteers', 'err'=>$rc['err']));
        }
        $rsp['volunteers'] = isset($rc['volunteers']) ? $rc['volunteers'] : array();

        $volunteer_ids = [];
        $customer_ids = [];
        foreach($rsp['volunteers'] as $v) {
            $volunteer_ids[] = $v['id'];
            if( $v['customer_id'] > 0 ) {
                $customer_ids[] = $v['customer_id'];
            }
        }

        //
        // Load tags
        //
        if( isset($volunteer_ids) && count($volunteer_ids) > 0 ) {
        }

        //
        // Load Phones
        //
        if( isset($customer_ids) && count($customer_ids) > 0 ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQuoteIDs');
            $strsql = "SELECT phones.customer_id, "
                . "phones.id, "
                . "phones.phone_label, "
                . "phones.phone_number "
                . "FROM ciniki_customer_phones AS phones "
                . "WHERE phones.customer_id IN (" . ciniki_core_dbQuoteIDs($ciniki, $customer_ids) . ") "
                . "AND phones.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . "ORDER BY phones.customer_id, phones.phone_label "
                . "";
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
            $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
                array('container'=>'customers', 'fname'=>'customer_id', 'fields'=>array()),
                array('container'=>'phones', 'fname'=>'id', 'fields'=>array('id', 'phone_label', 'phone_number')),
                ));
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1607', 'msg'=>'Unable to load phones', 'err'=>$rc['err']));
            }
            $phones = isset($rc['customers']) ? $rc['customers'] : array();
        }
            
        //
        // Load Emails
        //
        if( isset($customer_ids) && count($customer_ids) > 0 ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQuoteIDs');
            $strsql = "SELECT emails.customer_id, "
                . "emails.id, "
                . "emails.email "
                . "FROM ciniki_customer_emails AS emails "
                . "WHERE emails.customer_id IN (" . ciniki_core_dbQuoteIDs($ciniki, $customer_ids) . ") "
                . "AND emails.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . "ORDER BY emails.customer_id, emails.email "
                . "";
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
            $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
                array('container'=>'customers', 'fname'=>'customer_id', 'fields'=>array()),
                array('container'=>'emails', 'fname'=>'id', 'fields'=>array('id', 'email')),
                ));
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1657', 'msg'=>'Unable to load emails', 'err'=>$rc['err']));
            }
            $emails = isset($rc['customers']) ? $rc['customers'] : array();
        }


    } elseif( isset($args['volunteers']) && $args['volunteers'] == 'basic' ) {
        //
        // Get the list of volunteers
        //
        $strsql = "SELECT volunteers.id, "
            . "volunteers.status, "
            . "volunteers.status AS status_text, "
            . "volunteers.customer_id, "
            . "customers.display_name AS customer_name, "
            . "IF(volunteers.shortname <> '', volunteers.shortname, customers.display_name) AS display_name, "
            . "shifts.id AS shift_id, "
            . "shifts.shift_date, "
            . "TIME_TO_SEC(shifts.start_time) AS start_seconds, "
            . "TIME_TO_SEC(shifts.end_time) AS end_seconds "
            . "FROM ciniki_musicfestival_volunteers AS volunteers ";
        $strsql .= $tags_strsql;
        $strsql .= "LEFT JOIN ciniki_customers AS customers ON ("
                . "volunteers.customer_id = customers.id "
                . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_volunteer_assignments AS assignments USE INDEX (festival_id) ON ("
                . "volunteers.id = assignments.volunteer_id "
                . "AND assignments.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_volunteer_shifts AS shifts ON ("
                . "assignments.shift_id = shifts.id "
                . "AND shifts.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "WHERE volunteers.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' ";
        if( isset($args['status']) && $args['status'] != '' && $args['status'] != '0' && is_numeric($args['status'])) {
            $strsql .= "AND volunteers.status = '" . ciniki_core_dbQuote($ciniki, $args['status']) . "' ";
        } else {
            $strsql .= "AND volunteers.status < 80 ";
        }
        $strsql .= "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' ";
        if( isset($args['pending']) && $args['pending'] == 'yes' ) {
            $strsql .= "AND volunteers.status = 10 ";
        }
        $strsql .= "ORDER BY customer_name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'volunteers', 'fname'=>'id', 
                'fields'=>array('id', 'status', 'status_text', 'customer_id', 'display_name', 'customer_name'),
                'maps'=>array('status_text'=>$maps['volunteer']['status']),
                ),
            array('container'=>'shifts', 'fname'=>'shift_id', 
                'fields'=>array('id'=>'shift_id', 'shift_date', 'start_seconds', 'end_seconds'),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1619', 'msg'=>'Unable to load volunteers', 'err'=>$rc['err']));
        }
        $rsp['volunteers'] = isset($rc['volunteers']) ? $rc['volunteers'] : array();
    }
    if( isset($rsp['volunteers']) ) {
        //
        // Calculate hours
        //
        $rsp['volunteer_num_shifts'] = 0;
        $rsp['volunteer_total_minutes'] = 0;
        $rsp['volunteer_total_hours_text'] = '';
        foreach($rsp['volunteers'] as $vid => $volunteer) {
            $rsp['volunteers'][$vid]['num_shifts'] = 0;
            $rsp['volunteers'][$vid]['total_minutes'] = 0;
            $rsp['volunteers'][$vid]['total_hours_text'] = '';
            if( isset($volunteer['shifts']) ) {
                $seconds = 0;
                foreach($volunteer['shifts'] as $shift) {
                    if( $shift['end_seconds'] < $shift['start_seconds'] ) {
                        $seconds += (86400 - $shift['start_seconds']) + $shift['end_seconds'];
                    } else {
                        $seconds += $shift['end_seconds'] - $shift['start_seconds'];
                    }
                    $rsp['volunteer_num_shifts']++;
                    $rsp['volunteers'][$vid]['num_shifts']++;
                }
                $rsp['volunteers'][$vid]['total_minutes'] = floor($seconds/60);
                $rsp['volunteer_total_minutes'] += floor($seconds/60);
                if( ($rsp['volunteers'][$vid]['total_minutes']%60) > 0 ) {
                    $rsp['volunteers'][$vid]['total_hours_text'] = round(floor($seconds/60)/60, 2);
                } else {
                    $rsp['volunteers'][$vid]['total_hours_text'] = floor($seconds/60/60);
                }
            }
            //
            // Check if phones exist and merge
            //
            $rsp['volunteers'][$vid]['phones'] = '';
            $rsp['volunteers'][$vid]['emails'] = '';
            if( isset($phones[$volunteer['customer_id']]['phones']) ) {
                foreach($phones[$volunteer['customer_id']]['phones'] as $phone) {
                    $rsp['volunteers'][$vid]['phones'] .= ($rsp['volunteers'][$vid]['phones'] != '' ? ', ' : '')
                        . (count($phones[$volunteer['customer_id']]['phones']) > 1 ? $phone['phone_label'] . ': ' : '')
                        . $phone['phone_number'];
                }
            }
            if( isset($emails[$volunteer['customer_id']]['emails']) ) {
                foreach($emails[$volunteer['customer_id']]['emails'] as $email) {
                    $rsp['volunteers'][$vid]['emails'] .= ($rsp['volunteers'][$vid]['emails'] != '' ? ', ' : '') . $email['email'];
                }
            }
        }
        if( $rsp['volunteer_total_minutes'] > 0 ) {
            if( ($rsp['volunteer_total_minutes']%60) > 0 ) {
                $rsp['volunteer_total_hours_text'] = round(floor($rsp['volunteer_total_minutes']/60), 1);
            } else {
                $rsp['volunteer_total_hours_text'] = floor($rsp['volunteer_total_minutes']/60);
            }
        }

        //
        // Load the volunteer shifts
        //
        if( isset($args['volunteer_id']) && $args['volunteer_id'] > 0 ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'volunteerLoad');
            $rc = ciniki_musicfestivals_volunteerLoad($ciniki, $args['tnid'], [ 
                'festival_id' => $args['festival_id'],
                'volunteer_id' => $args['volunteer_id'],
                'assignments' => isset($args['assignments']) ? $args['assignments'] : 'yes',
                'contact' => 'yes',
                ]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }
            $rsp['volunteer_shifts'] = isset($rc['volunteer']['shifts']) ? array_values($rc['volunteer']['shifts']) : [];
            $rsp['volunteer_details'] = $rc['volunteer']['details'];
        }

        if( isset($args['stats']) && $args['stats'] == 'yes' ) {
            $rsp['stats_volunteers'] = [];
            foreach($rsp['volunteers'] as $vid => $volunteer) {
                if( $volunteer['status'] == 30 ) {
                    $rsp['stats_overview']['approved_volunteers']['value']++;
                }
                if( $volunteer['status'] > 10 && $volunteer['num_shifts'] > 0 ) {
                    $rsp['stats_volunteers'][] = $volunteer;
                    $rsp['stats_overview']['active_volunteers']['value']++;
                    $rsp['stats_overview']['total_hours']['minutes'] += $volunteer['total_minutes'];
                    $rsp['stats_overview']['total_shifts']['value'] += $volunteer['num_shifts'];
                }
            }
        }
    }

    //
    // Load schedule
    //
    if( isset($args['schedule']) && $args['schedule'] == 'yes' ) {
        //
        // Get the list of schedule sections
        //
        $strsql = "SELECT sections.id, "
            . "sections.festival_id, "
            . "sections.name, "
            . "sections.sequence, "
            . "sections.flags, "
            . "sections.flags AS options "
            . "FROM ciniki_musicfestival_schedule_sections AS sections "
            . "WHERE sections.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' ";
        //
        // Only get live sections, no volunteers for virtual
        //
        if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x020000) ) {
            $strsql .= "AND ((sections.flags&0x0F00) = 0 OR (sections.flags&0x0100) = 0x0100) ";
        }
        $strsql .= "ORDER BY sections.sequence, sections.name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'sections', 'fname'=>'id', 
                'fields'=>array('id', 'festival_id', 'name', 'sequence', 'flags', 'options'),
                'flags' => array('options'=>$maps['schedulesection']['flags']),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $rsp['schedule_sections'] = isset($rc['sections']) ? $rc['sections'] : array();

        //
        // Load the divisions
        //
        if( isset($args['ssection_id']) && $args['ssection_id'] > 0 ) {
            $strsql = "SELECT divisions.id, "
                . "divisions.festival_id, "
                . "divisions.ssection_id, "
                . "divisions.flags, "
                . "divisions.flags AS options, "
                . "divisions.name, "
                . "DATE_FORMAT(divisions.division_date, '%a, %b %e, %Y') AS division_date_text, "
                . "IFNULL(IF(locations.shortname <> '', locations.shortname, locations.name), '') AS location_name, "
                . "GROUP_CONCAT(DISTINCT customers.display_name ORDER BY customers.display_name SEPARATOR ', ') AS adjudicator_name, "
                . "MIN(timeslots.slot_time) AS first_timeslot "
                . "FROM ciniki_musicfestival_schedule_divisions AS divisions "
                . "LEFT JOIN ciniki_musicfestival_adjudicatorrefs AS arefs ON ("
                    . "divisions.id = arefs.object_id "
                    . "AND arefs.object = 'ciniki.musicfestivals.scheduledivision' "
                    . "AND arefs.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_adjudicators AS adjudicators ON ("
                    . "arefs.adjudicator_id = adjudicators.id "
                    . "AND adjudicators.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "LEFT JOIN ciniki_customers AS customers ON ("
                    . "adjudicators.customer_id = customers.id "
                    . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_locations AS locations ON ("
                    . "divisions.location_id = locations.id "
                    . "AND locations.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_schedule_timeslots AS timeslots ON ("
                    . "divisions.id = timeslots.sdivision_id "
                    . "AND timeslots.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "WHERE divisions.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
                . "AND divisions.ssection_id = '" . ciniki_core_dbQuote($ciniki, $args['ssection_id']) . "' "
                . "AND divisions.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . "GROUP BY divisions.id "
                . "ORDER BY divisions.division_date, divisions.name, first_timeslot "
                . "";
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
            $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
                array('container'=>'divisions', 'fname'=>'id', 
                    'fields'=>array('id', 'festival_id', 'ssection_id', 'name', 'flags', 'options', 
                        'division_date_text', 'location_name', 'adjudicator_name', 
                        ),
                    'flags' => array('options'=>$maps['schedulesection']['flags']),
                    ),
                ));
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }
            if( isset($rc['divisions']) ) {
                $rsp['schedule_divisions'] = $rc['divisions'];
                $nplists['schedule_divisions'] = array();
                foreach($rsp['schedule_divisions'] as $iid => $scheduledivision) {
                    $nplists['schedule_divisions'][] = $scheduledivision['id'];
                }
            } else {
                $rsp['schedule_divisions'] = array();
                $nplists['schedule_divisions'] = array();
            }
        }

        //
        // Load the list of shifts and volunteers signed up for those shifts
        //
        if( isset($args['sdivision_id']) && $args['sdivision_id'] > 0 ) {
            $strsql = "SELECT divisions.id, "
                . "DATE_FORMAT(divisions.division_date, '%Y-%m-%d') AS division_date, "
                . "divisions.location_id, "
                . "IFNULL(locations.building_id, 0) AS building_id "
                . "FROM ciniki_musicfestival_schedule_divisions AS divisions "
                . "LEFT JOIN ciniki_musicfestival_locations AS locations ON ("
                    . "divisions.location_id = locations.id "
                    . "AND locations.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "WHERE divisions.id = '" . ciniki_core_dbQuote($ciniki, $args['sdivision_id']) . "' "
                . "AND divisions.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . "";
            $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'division');
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1305', 'msg'=>'Unable to load division', 'err'=>$rc['err']));
            }
            if( !isset($rc['division']) ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1306', 'msg'=>'Unable to find requested division'));
            }
            $division = $rc['division'];

            //
            // Load the shifts
            //
            $strsql = "SELECT shifts.id, "
                . "DATE_FORMAT(shifts.shift_date, '%a, %b %e, %Y') AS shift_date, "
                . "DATE_FORMAT(shifts.shift_date, 'Ymd') AS sort_shift_date, "
                . "TIME_FORMAT(shifts.start_time, '%l:%i %p') as start_time, "
                . "TIME_FORMAT(shifts.end_time, '%l:%i %p') AS end_time, "
                . "TIME_FORMAT(shifts.start_time, '%H%i') as sort_start_time, "
                . "TIME_FORMAT(shifts.end_time, '%H%i') as sort_end_time, "
                . "shifts.role, "
                . "shifts.min_volunteers, "
                . "shifts.max_volunteers, "
                . "volunteers.id AS volunteer_id, "
                . "assignments.status AS assignment_status, "
                . "assignments.status AS assignment_status_text, "
                . "IF(volunteers.shortname <> '', volunteers.shortname, customers.display_name) AS names "
                . "FROM ciniki_musicfestival_volunteer_shifts AS shifts "
                . "LEFT JOIN ciniki_musicfestival_volunteer_assignments AS assignments ON ("
                    . "shifts.id = assignments.shift_id "
                    . "AND assignments.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_volunteers AS volunteers ON ("
                    . "assignments.volunteer_id = volunteers.id "
                    . "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "LEFT JOIN ciniki_customers AS customers ON ("
                    . "volunteers.customer_id = customers.id "
                    . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                    . ") "
                . "WHERE shifts.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
                . "AND shifts.shift_date = '" . ciniki_core_dbQuote($ciniki, $division['division_date']) . "' "
                . "AND ("
                    . "(object = 'ciniki.musicfestivals.location' "
                    . "AND object_id = '" . ciniki_core_dbQuote($ciniki, $division['location_id']) . "' "
                    . ") OR ("
                    . "object = 'ciniki.musicfestivals.building' "
                    . "AND object_id = '" . ciniki_core_dbQuote($ciniki, $division['building_id']) . "' "
                    . "))"
                . "ORDER BY shifts.role, shifts.start_time, names "
                . "";
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
            $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
                array('container'=>'shifts', 'fname'=>'id', 
                    'fields'=>array('id', 'shift_date', 'sort_shift_date', 
                        'start_time', 'end_time', 'sort_start_time', 'sort_end_time', 
                        'role', 'min_volunteers', 'max_volunteers',
                        ),
                    ),
                array('container'=>'volunteers', 'fname'=>'volunteer_id', 
                    'fields'=>array('id'=>'volunteer_id', 'name'=>'names', 'assignment_status', 'assignment_status_text'),
                    'maps'=>array('assignment_status_text'=>$maps['volunteerassignment']['status']),
                    ),
                ));
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1308', 'msg'=>'Unable to load shifts', 'err'=>$rc['err']));
            }
            $rsp['schedule_vshifts'] = isset($rc['shifts']) ? $rc['shifts'] : array();
            foreach($rsp['schedule_vshifts'] as $sid => $shift) {
                $rsp['schedule_vshifts'][$sid]['num_volunteers'] = isset($shift['volunteers']) ? count($shift['volunteers']) : 0;
                $rsp['schedule_vshifts'][$sid]['names'] = '';
                if( isset($shift['volunteers']) ) {
                    foreach($shift['volunteers'] as $volunteer) {
                        $rsp['schedule_vshifts'][$sid]['names'] .= ($rsp['schedule_vshifts'][$sid]['names'] != '' ? '<br>' : '')
                            . $volunteer['name']
                            . ($volunteer['assignment_status'] != 30 ? ' [' . $volunteer['assignment_status_text'] . ']' : '');
                    }
                }

            }
        }
    }

    //
    // Load the shifts
    //
    if( isset($args['shifts']) && $args['shifts'] == 'yes' ) {
        $strsql = "SELECT shifts.id, "
            . "DATE_FORMAT(shifts.shift_date, '%a, %b %e, %Y') AS shift_date, "
            . "DATE_FORMAT(shifts.shift_date, '%Y-%m-%d') AS sort_shift_date, "
            . "TIME_FORMAT(shifts.start_time, '%l:%i %p') as start_time, "
            . "TIME_FORMAT(shifts.end_time, '%l:%i %p') AS end_time, "
            . "TIME_FORMAT(shifts.start_time, '%H%i') as sort_start_time, "
            . "TIME_FORMAT(shifts.end_time, '%H%i') as sort_end_time, "
            . "shifts.object, "
            . "shifts.object_id, "
            . "shifts.role, "
            . "shifts.min_volunteers, "
            . "shifts.max_volunteers, "
            . "volunteers.id AS volunteer_id, "
            . "assignments.status AS assignment_status, "
            . "assignments.status AS assignment_status_text, "
            . "IF(volunteers.shortname <> '', volunteers.shortname, customers.display_name) AS names, "
            . "IFNULL(phones.phone_number, '') AS cell_number "
            . "FROM ciniki_musicfestival_volunteer_shifts AS shifts ";
        if( isset($args['pending']) && $args['pending'] == 'yes' ) {
            $strsql .= "INNER JOIN ciniki_musicfestival_volunteer_assignments AS assignments ON ("
                . "shifts.id = assignments.shift_id "
                . "AND assignments.status = 10 "
                . "AND assignments.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        } else {
            $strsql .= "LEFT JOIN ciniki_musicfestival_volunteer_assignments AS assignments ON ("
                . "shifts.id = assignments.shift_id "
                . "AND assignments.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") ";
        }
        $strsql .= "LEFT JOIN ciniki_musicfestival_volunteers AS volunteers ON ("
                . "assignments.volunteer_id = volunteers.id "
                . "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_customers AS customers ON ("
                . "volunteers.customer_id = customers.id "
                . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_customer_phones AS phones ON ("
                . "customers.id = phones.customer_id "
                . "AND phones.phone_label = 'Cell' "
                . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "WHERE shifts.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "";
        if( isset($args['shift_date']) && $args['shift_date'] == 'upcoming' ) {
            $strsql .= "AND shifts.shift_date >= '" . ciniki_core_dbQuote($ciniki, $now->format('Y-m-d')) . "' ";
        } elseif( isset($args['shift_date']) && $args['shift_date'] != '' ) {
            $strsql .= "AND shifts.shift_date = '" . ciniki_core_dbQuote($ciniki, $args['shift_date']) . "' ";
        }
        if( isset($args['object']) && $args['object'] != '' && isset($args['object_id']) && $args['object_id'] != '' ) {
            $strsql .= "AND ((shifts.object = '" . ciniki_core_dbQuote($ciniki, $args['object']) . "' "
                . "AND shifts.object_id = '" . ciniki_core_dbQuote($ciniki, $args['object_id']) . "') ";
            if( $args['object'] == 'ciniki.musicfestivals.building' && count($room_ids) > 0 ) {
                ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQuoteIDs');
                $strsql .= "OR (shifts.object = 'ciniki.musicfestivals.location' "
                    . "AND shifts.object_id IN (" . ciniki_core_dbQuoteIDs($ciniki, $room_ids) . ")) ";
            }
            $strsql .= ") ";
        }
        if( isset($args['role']) && $args['role'] != '' ) {
            $strsql .= "AND shifts.role = '" . ciniki_core_dbQuote($ciniki, $args['role']) . "' ";
        }
        // Sort done in php
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'shifts', 'fname'=>'id', 
                'fields'=>array('id', 'shift_date', 'sort_shift_date', 
                    'start_time', 'end_time', 'sort_start_time', 'sort_end_time', 
                    'object', 'object_id', 'role', 'min_volunteers', 'max_volunteers',
                    ),
                ),
            array('container'=>'volunteers', 'fname'=>'volunteer_id', 
                'fields'=>array('id'=>'volunteer_id', 'name'=>'names', 'assignment_status', 'assignment_status_text', 'cell'=>'cell_number'),
                'maps'=>array('assignment_status_text'=>$maps['volunteerassignment']['status']),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1405', 'msg'=>'Unable to load shifts', 'err'=>$rc['err']));
        }
        $rsp['shifts'] = isset($rc['shifts']) ? $rc['shifts'] : array();

        $total_shifts = 0;
        $shifts_filled = 0;
        foreach($rsp['shifts'] as $sid => $shift) {
            $total_shifts++;
            if( isset($locations["{$shift['object']}:{$shift['object_id']}"]) ) {
                $rsp['shifts'][$sid]['location_shortname'] = $locations["{$shift['object']}:{$shift['object_id']}"]['shortname'];
                $rsp['shifts'][$sid]['location_name'] = $locations["{$shift['object']}:{$shift['object_id']}"]['name'];
                $rsp['shifts'][$sid]['building_name'] = $locations["{$shift['object']}:{$shift['object_id']}"]['building_name'];
                $rsp['shifts'][$sid]['roomname'] = $locations["{$shift['object']}:{$shift['object_id']}"]['roomname'];
                if( $shift['object'] == 'ciniki.musicfestivals.building' ) {
                    $rsp['shifts'][$sid]['building_id'] = $shift['object_id'];
                } else {
                    $rsp['shifts'][$sid]['building_id'] = $locations["{$shift['object']}:{$shift['object_id']}"]['building_id'];
                }
            } else {
                $rsp['shifts'][$sid]['location_shortname'] = '';
                $rsp['shifts'][$sid]['location_name'] = '';
                $rsp['shifts'][$sid]['building_name'] = '';
                $rsp['shifts'][$sid]['roomname'] = '';
            }
            $rsp['shifts'][$sid]['num_volunteers'] = isset($shift['volunteers']) ? count($shift['volunteers']) : 0;
            if( $shift['min_volunteers'] <= $rsp['shifts'][$sid]['num_volunteers'] ) {
                $shifts_filled++;
            }
            $rsp['shifts'][$sid]['names'] = '';
            $rsp['shifts'][$sid]['names_cell'] = '';
            if( isset($shift['volunteers']) ) {
                foreach($shift['volunteers'] as $volunteer) {
                    $rsp['shifts'][$sid]['names'] .= ($rsp['shifts'][$sid]['names'] != '' ? '<br>' : '')
                        . $volunteer['name']
                        . ($volunteer['assignment_status'] != 30 ? ' [' . $volunteer['assignment_status_text'] . ']' : '');
                    $rsp['shifts'][$sid]['names_cell'] .= ($rsp['shifts'][$sid]['names_cell'] != '' ? '<br>' : '')
                        . $volunteer['name']
                        . ($volunteer['cell'] != '' ? ' [' . $volunteer['cell'] . ']' : '');
                }
            }
        }
        if( $total_shifts > 0 ) {
            $filled_percent = number_format(($shifts_filled/$total_shifts) * 100, 1);
            $rsp['shifts_stats_line'] = "{$shifts_filled} of {$total_shifts} ({$filled_percent}%)";
        }
        uasort($rsp['shifts'], function($a, $b) {
            if( $a['sort_shift_date'] != $b['sort_shift_date'] ) {    
                return strnatcasecmp($a['sort_shift_date'], $b['sort_shift_date']);
            }
            if( $a['location_name'] != $b['location_name'] ) {    
                return strnatcasecmp($a['location_name'], $b['location_name']);
            }
            if( $a['role'] != $b['role'] ) {    
                return strnatcasecmp($a['role'], $b['role']);
            }
            if( $a['sort_start_time'] == $b['sort_start_time'] ) {
                return 0;
            }
            return $a['sort_start_time'] < $b['sort_start_time'] ? -1 : 1;
            });
        $rsp['shifts'] = array_values($rsp['shifts']);

        //
        // Check if shifts should be output
        //
        if( isset($args['output']) && $args['output'] == 'dailypdf' ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'volunteersDailyShiftsPDF');
            return ciniki_musicfestivals_templates_volunteersDailyShiftsPDF($ciniki, $args['tnid'], [
                'shifts' => $rsp['shifts'],
                'festival' => $festival,
                'download' => 'yes',
                'filename' => 'Volunteer Daily Shifts.pdf'
                ]);
        } elseif( isset($args['output']) && $args['output'] == 'locationspdf' ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'volunteersShiftsPDF');
            return ciniki_musicfestivals_templates_volunteersShiftsPDF($ciniki, $args['tnid'], [
                'shifts' => $rsp['shifts'],
                'festival' => $festival,
                'download' => 'yes',
                'filename' => 'Volunteer Shifts.pdf'
                ]);
        }
    }

    // ********************
    // Load the filters 
    // ********************

    //
    // Load the shift dates
    //
    if( isset($args['shift_dates']) && $args['shift_dates'] == 'yes' ) {
        $strsql = "SELECT DISTINCT shift_date, "
            . "shift_date AS shift_date_text "
            . "FROM ciniki_musicfestival_volunteer_shifts AS shifts "
            . "WHERE festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "AND tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . "ORDER BY shift_date "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'shift_dates', 'fname'=>'shift_date', 
                'fields'=>array('shift_date', 'shift_date_text'),
                'dtformat'=>array('shift_date_text'=>'D, M j, Y'),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1226', 'msg'=>'Unable to load dates', 'err'=>$rc['err']));
        }
        $rsp['shift_dates'] = isset($rc['shift_dates']) ? $rc['shift_dates'] : array();
    }

    //
    // Locations
    //
    if( isset($args['locations']) && $args['locations'] == 'yes' ) {
        $rsp['locations'] = $locations;
    }

    //
    // Load the statuses
    //
    if( isset($args['statuses']) && $args['statuses'] == 'yes' ) {
        $strsql = "SELECT status, COUNT(*) AS num_volunteers "
            . "FROM ciniki_musicfestival_volunteers AS volunteers "
            . "WHERE volunteers.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . "GROUP BY status "
            . "ORDER BY status "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQueryList2');
        $rc = ciniki_core_dbQueryList2($ciniki, $strsql, 'ciniki.musicfestivals', 'statuses');
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $statuses = isset($rc['statuses']) ? $rc['statuses'] : array();
        $total = 0;
        foreach($rc['statuses'] as $s) {
            $total += $s;
        }

        $rsp['statuses'] = [
            ['status' => 0, 'status_text' => 'All' . ($total > 0 ? " ({$total})" : '')],
            ['status' => 10, 'status_text' => 'Applied' . (isset($rc['statuses'][10]) && $rc['statuses'][10] > 0 ? ' (' . $rc['statuses'][10] . ')' : '')],
            ['status' => 30, 'status_text' => 'Approved' . (isset($rc['statuses'][30]) && $rc['statuses'][30] > 0 ? ' (' . $rc['statuses'][30] . ')' : '')],
            ['status' => 80, 'status_text' => 'Declined' . (isset($rc['statuses'][80]) && $rc['statuses'][80] > 0 ? ' (' . $rc['statuses'][80] . ')' : '')],
            ];
    }

    if( (isset($args['roles']) && $args['roles'] == 'yes')
        || (isset($args['days']) && $args['days'] == 'yes')
        || (isset($args['times']) && $args['times'] == 'yes')
        || (isset($args['disciplines']) && $args['disciplines'] == 'yes')
        || (isset($args['skills']) && $args['skills'] == 'yes')
        || (isset($args['user_tags']) && $args['user_tags'] == 'yes')
        ) {
        $strsql = "SELECT tags.tag_type, tags.tag_name, COUNT(tags.volunteer_id) AS num_volunteers "
            . "FROM ciniki_musicfestival_volunteer_tags AS tags "
            . "INNER JOIN ciniki_musicfestival_volunteers AS volunteers ON ("
                . "tags.volunteer_id = volunteers.id "
                . "AND volunteers.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
                . "AND volunteers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "WHERE tags.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . "GROUP BY tags.tag_type, tags.tag_name "
            . "ORDER BY tags.tag_type, tags.tag_name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
        $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'types', 'fname'=>'tag_type', 'fields'=>array('type'=>'tag_type')),
            array('container'=>'tags', 'fname'=>'tag_name', 'fields'=>array('id'=>'tag_name', 'name'=>'tag_name', 'num_volunteers')),
            ));
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $tag_types = isset($rc['types']) ? $rc['types'] : array();
    }

    //
    // Roles
    //
    if( isset($args['roles']) && $args['roles'] == 'yes' ) {
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'volunteerRolesLoad');
        $rc = ciniki_musicfestivals_volunteerRolesLoad($ciniki, $args['tnid'], [
            'festival' => $festival,
            'tags' => isset($tag_types[50]['tags']) ? $tag_types[50]['tags'] : null,
// **note** adding the number of volunteers gets confusing, too many numbers in filters
//            'num' => isset($args['volunteers']) ? 'yes' : 'no',
            ]);
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $rsp['roles'] = isset($rc['roles']) ? $rc['roles'] : array();
    }
        
    if( isset($args['days']) && $args['days'] == 'yes' ) {
        $rsp['days'] = [];
        if( isset($festival['volunteers-availability-days']) && $festival['volunteers-availability-days'] != '' ) {
            $values = preg_split('/\s*\n\s*/', trim($festival['volunteers-availability-days']));
            foreach($values as $value) {
                $rsp['days'][$value] = ['id'=>$value, 'name'=>$value];
            }
        }
        if( isset($tag_types[10]['tags']) ) {
            foreach($tag_types[10]['tags'] as $tag) {
                if( !isset($rsp['days'][$tag['id']]) ) {
                    $rsp['days'][$tag['id']] = $tag;
                }
            }
        }
        array_unshift($rsp['days'], ['id'=>'all', 'name'=>'All']);
        $rsp['days'] = array_values($rsp['days']);
    }
    if( isset($args['times']) && $args['times'] == 'yes' ) {
        $rsp['times'] = [];
        if( isset($festival['volunteers-availability-times']) && $festival['volunteers-availability-times'] != '' ) {
            $values = preg_split('/\s*\n\s*/', trim($festival['volunteers-availability-times']));
            foreach($values as $value) {
                $rsp['times'][$value] = ['id'=>$value, 'name'=>$value];
            }
        }
        if( isset($tag_types[20]['tags']) ) {
            foreach($tag_types[20]['tags'] as $tag) {
                if( !isset($rsp['times'][$tag['id']]) ) {
                    $rsp['times'][$tag['id']] = $tag;
                }
            }
        }
        array_unshift($rsp['times'], ['id'=>'all', 'name'=>'All']);
        $rsp['times'] = array_values($rsp['times']);
    }
    if( isset($args['skills']) && $args['skills'] == 'yes' ) {
        $rsp['skills'] = [];
        if( isset($festival['volunteers-skills']) && $festival['volunteers-skills'] != '' ) {
            $values = preg_split('/\s*,\s*/', trim($festival['volunteers-skills']));
            foreach($values as $value) {
                $rsp['skills'][$value] = ['id'=>$value, 'name'=>$value];
            }
        }
        if( isset($tag_types[30]['tags']) ) {
            foreach($tag_types[30]['tags'] as $tag) {
                if( !isset($rsp['skills'][$tag['id']]) ) {
                    $rsp['skills'][$tag['id']] = $tag;
                }
            }
            uasort($rsp['skills'], function($a, $b) {
                return strnatcasecmp($a['name'], $b['name']);
                });
        }
        array_unshift($rsp['skills'], ['id'=>'all', 'name'=>'All']);
        $rsp['skills'] = array_values($rsp['skills']);
    }
    if( isset($args['disciplines']) && $args['disciplines'] == 'yes' ) {
        $rsp['disciplines'] = [];
        if( isset($festival['volunteers-disciplines']) && $festival['volunteers-disciplines'] != '' ) {
            $values = preg_split('/\s*,\s*/', trim($festival['volunteers-disciplines']));
            foreach($values as $value) {
                $rsp['disciplines'][$value] = ['id'=>$value, 'name'=>$value];
            }
        }
        if( isset($tag_types[35]['tags']) ) {
            foreach($tag_types[35]['tags'] as $tag) {
                if( !isset($rsp['disciplines'][$tag['id']]) ) {
                    $rsp['disciplines'][$tag['id']] = $tag;
                }
            }
            uasort($rsp['disciplines'], function($a, $b) {
                return strnatcasecmp($a['name'], $b['name']);
                });
        }
        array_unshift($rsp['disciplines'], ['id'=>'all', 'name'=>'All']);
        $rsp['disciplines'] = array_values($rsp['disciplines']);
    }
    if( isset($args['user_tags']) && $args['user_tags'] == 'yes' ) {
        $rsp['user_tags'] = isset($tag_types[70]['tags']) ? $tag_types[70]['tags'] : [];
        array_unshift($rsp['user_tags'], ['id'=>'all', 'name'=>'All']);
        $rsp['user_tags'] = array_values($rsp['user_tags']);
    }

    //
    // Get the list of resources
    //
    if( isset($args['resourcecategory']) && $args['resourcecategory'] != '' ) {
        $strsql = "SELECT resources.id, "
            . "resources.name, "
            . "resources.resourcetype, "
            . "resources.resourcetype AS resourcetype_text, "
            . "resources.category, "
            . "resources.synopsis, "
            . "resources.url "
            . "FROM ciniki_musicfestival_volunteer_resources AS resources "
            . "WHERE tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . "AND resources.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "";
        if( isset($args['resourcecategory']) && $args['resourcecategory'] != 'All' ) {
            $strsql .= "AND category = '" . ciniki_core_dbQuote($ciniki, $args['resourcecategory']) . "' ";
        }
        $strsql .= "ORDER BY category, name "
            . "";

        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.volunteers', array(
            array('container'=>'resources', 'fname'=>'id', 
                'fields'=>array('id', 'name', 'resourcetype', 'resourcetype_text', 'category', 'synopsis', 'url'),
                'maps'=>array('resourcetype_text'=>$maps['volunteerresource']['resourcetype']),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $rsp['resources'] = isset($rc['resources']) ? $rc['resources'] : array();
        $resource_ids = array();
        foreach($rsp['resources'] as $iid => $resource) {
            $resource_ids[] = $resource['id'];
        }
    }

    //
    // Get the list of categories
    //
    if( isset($args['resourcecategories']) && $args['resourcecategories'] == 'yes' ) {
        $strsql = "SELECT DISTINCT category "
            . "FROM ciniki_musicfestival_volunteer_resources AS resources "
            . "WHERE tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . "AND resources.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "ORDER BY category "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.volunteers', array(
            array('container'=>'categories', 'fname'=>'category', 
                'fields'=>array('label'=>'category', 'value'=>'category'),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1623', 'msg'=>'Unable to load categories', 'err'=>$rc['err']));
        }
        $rsp['resourcecategories'] = isset($rc['categories']) ? $rc['categories'] : array();
        array_unshift($rsp['resourcecategories'], array('label'=>'All', 'value'=>'All'));
    }

    //
    // Do any final formatting on stats
    //
    if( isset($args['stats']) && $args['stats'] == 'yes' ) {
        if( $rsp['stats_overview']['active_volunteers']['value'] == 0 ) {
            $rsp['stats_overview']['active_volunteers']['value'] = '';
        }
        if( $rsp['stats_overview']['approved_volunteers']['value'] == 0 ) {
            $rsp['stats_overview']['approved_volunteers']['value'] = '';
        }
        if( $rsp['stats_overview']['total_hours']['minutes'] > 0 ) {
            if( ($rsp['stats_overview']['total_hours']['minutes']%60) > 0 ) {
                $rsp['stats_overview']['total_hours']['value'] = round($rsp['stats_overview']['total_hours']['minutes']/60, 2);
            } else {
                $rsp['stats_overview']['total_hours']['value'] = floor($rsp['stats_overview']['total_hours']['minutes']/60);
            }
        } else {
            $rsp['stats_overview']['total_hours']['value'] = '';
        }
        if( $rsp['stats_overview']['total_shifts']['value'] == 0 ) {
            $rsp['stats_overview']['total_shifts']['value'] = '';
        }
        $rsp['stats_overview'] = array_values($rsp['stats_overview']);
    }

    return $rsp;
}
?>
