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
function ciniki_musicfestivals_wng_accountVolunteerFestivalsProcess(&$ciniki, $tnid, &$request, $args) {

    $blocks = array();

    $settings = isset($request['site']['settings']) ? $request['site']['settings'] : array();
    $display = 'main';
    $request['cur_uri_pos']+=2;
    $base_url = $request['ssl_domain_base_url'] . '/account/musicfestival/volunteer';

    //
    // Load current festivals
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'wng', 'loadCurrentFestivals');
    $rc = ciniki_musicfestivals_wng_loadCurrentFestivals($ciniki, $tnid, $request);
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.884', 'msg'=>'', 'err'=>$rc['err']));
    }
    if( !isset($rc['festivals']) || count($rc['festivals']) <= 0 ) {
        return array('stat'=>'ok', 'blocks'=>[]);
    }
    $festivals = $rc['festivals'];
    $volunteer_shifts = [];
    $approved = 'no';

    foreach($festivals as $fid => $festival) {
        $festivals[$fid]['volunteer_status'] = '';
        $festivals[$fid]['buttons'] = '';

        //
        // Check if the customer is a volunteer
        //
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'volunteerLoad');
        $rc = ciniki_musicfestivals_volunteerLoad($ciniki, $tnid, [
            'festival_id' => $festival['id'],
            'customer_id' => $request['session']['customer']['id'],
            'assignments' => 'upcoming',
            ]);
        if( $rc['stat'] == 'noexist' ) {
            $festivals[$fid]['buttons'] .= "<a class='button' href='{$base_url}/{$festival['permalink']}/apply'>Apply</a>";
        } elseif( $rc['stat'] == 'ok' && $rc['volunteer']['status'] >= 80 ) {
            // Declined volunteers are blocked
            return array('stat'=>'ok', 'blocks' => [[
                'type' => 'msg',
                'level' => 'error',
                'content' => 'No volunteer profile found',
                ]]);
        } elseif( $rc['stat'] != 'ok' ) {
            return array('stat'=>'ok', 'blocks' => [[
                'type' => 'msg',
                'level' => 'error',
                'content' => 'Internal errors retrieving profile',
                ]]);
        } else {
            $festivals[$fid]['volunteer'] = $rc['volunteer'];
            if( $rc['volunteer']['status'] == 10 ) {
                $festivals[$fid]['volunteer_status'] = 'Applied';
            } elseif( $rc['volunteer']['status'] == 30 ) {
                $festivals[$fid]['volunteer_status'] = 'Approved';
                $approved = 'yes';
            }
            $festivals[$fid]['buttons'] .= "<a class='button' href='{$base_url}/{$festival['permalink']}/edit'>Edit Profile</a>";

            //
            // Merge shifts
            //
            if( isset($festivals[$fid]['volunteer']['shifts']) ) {
                foreach($festivals[$fid]['volunteer']['shifts'] as $shift) {
                    $permalink = ciniki_core_makePermalink($ciniki, $shift['role']);
                    $shift['buttons'] = "<a class='button' href='{$base_url}/shifts/{$shift['uuid']}?back=profile'>Open</a>";
                    $volunteer_shifts[] = $shift;
                }
            }
        }

        if( isset($request['uri_split'][($request['cur_uri_pos']+1)])
            && $request['uri_split'][($request['cur_uri_pos']+1)] == $festival['permalink'] 
            ) {
            if( isset($request['uri_split'][($request['cur_uri_pos']+2)])
                && $request['uri_split'][($request['cur_uri_pos']+2)] == 'apply'
                ) {
                ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'wng', 'accountVolunteerProfileProcess');
                return ciniki_musicfestivals_wng_accountVolunteerProfileProcess($ciniki, $tnid, $request, [
                    'festival' => $festival,
                    'editable' => 'yes',
                    'signup' => 'yes',
                    ]);
            }
            elseif( isset($request['uri_split'][($request['cur_uri_pos']+2)])
                && $request['uri_split'][($request['cur_uri_pos']+2)] == 'edit'
                ) {
                ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'wng', 'accountVolunteerProfileProcess');
                return ciniki_musicfestivals_wng_accountVolunteerProfileProcess($ciniki, $tnid, $request, [
                    'festival' => $festival,
                    'volunteer' => $festivals[$fid]['volunteer'],
                    'editable' => 'yes',
                    ]);
            }
            elseif( isset($request['uri_split'][($request['cur_uri_pos']+3)]) 
                && $request['uri_split'][($request['cur_uri_pos']+2)] == 'resource'
                ) {
                $filename = urldecode($request['uri_split'][($request['cur_uri_pos']+3)]);
                $strsql = "SELECT id, uuid, org_filename "
                    . "FROM ciniki_musicfestival_volunteer_resources "
                    . "WHERE tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                    . "AND festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
                    . "AND org_filename = '" . ciniki_core_dbQuote($ciniki, $filename) . "' "
                    . "";
                $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'resource');
                if( $rc['stat'] != 'ok' ) {
                    return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1606', 'msg'=>'Unable to load resource', 'err'=>$rc['err']));
                }
                if( !isset($rc['resource']) ) {
                    $blocks[] = array(
                        'type' => 'msg', 
                        'level' => 'error',
                        'content' => 'File not found',
                        );
                } else {
                    $resource = $rc['resource'];

                    //
                    // Get the tenant storage directory
                    //
                    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'hooks', 'storageDir');
                    $rc = ciniki_tenants_hooks_storageDir($ciniki, $tnid, array());
                    if( $rc['stat'] != 'ok' ) {
                        return $rc;
                    }
                    $tenant_storage_dir = $rc['storage_dir'];

                    //
                    // Build the storage filename
                    //
                    $storage_filename = $tenant_storage_dir . '/ciniki.musicfestivals/volunteerfiles/' . $resource['uuid'][0] . '/' . $resource['uuid'];
                    if( file_exists($storage_filename) ) {
                        header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); 
                        header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT"); 
                        header('Cache-Control: no-cache, must-revalidate');
                        header('Pragma: no-cache');

                        $finfo = finfo_open(FILEINFO_MIME);
                        if( $finfo ) {
                            $content_type = finfo_file($finfo, $storage_filename);
                            if( $content_type != '' ) {
                                header('Content-Type: ' . $content_type);
                            }
                        }

                        // Specify Filename
                        header('Content-Disposition: filename="' . $resource['org_filename'] . '"');
                        header('Content-Length: ' . filesize($storage_filename));
                        header('Cache-Control: max-age=0');

                        $fp = fopen($storage_filename, 'rb');
                        fpassthru($fp);

                        return array('stat'=>'exit');
                    } else {
                        $blocks[] = array(
                            'type' => 'msg', 
                            'level' => 'error',
                            'content' => 'File not found',
                            );
                    }
                }
            }
        }
    }

    //
    // Check if shifts requested
    //
    if( isset($request['uri_split'][($request['cur_uri_pos']+1)])
        && $request['uri_split'][($request['cur_uri_pos']+1)] == 'shifts'
        ) {
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'wng', 'accountVolunteerShiftsProcess');
        return ciniki_musicfestivals_wng_accountVolunteerShiftsProcess($ciniki, $tnid, $request, [
            'festivals' => $festivals,
            ]);
    }


    //
    // Display list of festivals
    //
    $blocks[] = [
        'type' => 'title',
        'level' => 1,
        'title' => 'Volunteer',
        ];
    if( count($festivals) > 0 ) {
        $blocks[] = [
            'type' => 'table', 
            'headers' => 'no',
            'class' => 'limit-width limit-width-60',
            'columns' => [
                ['label' => 'Festival', 'field'=>'name'],
                ['label' => 'Status', 'class'=>'alignright', 'field'=>'volunteer_status'],
                ['label' => 'Actions', 'class'=>'alignright', 'field'=>'buttons'],
                ],
            'rows' => $festivals,
            ];
    }

    //
    // Display the upcoming shifts for each festival
    //
    if( $approved == 'yes' ) {
        if( count($volunteer_shifts) > 0 ) {
            
            uasort($volunteer_shifts, function($a, $b) {
                if( $a['timestamp'] == $b['timestamp'] ) {
                    return 0;
                }
                return $a['timestamp'] < $b['timestamp'] ? -1 : 1;
                });

            $blocks[] = [
                'type' => 'table',
                'title' => 'My Upcoming Shifts',
                'columns' => [
                    ['label' => 'Date', 'field' => 'shift_date'],
                    ['label' => 'Time', 'field' => 'shift_times'],
                    ['label' => 'Location', 'field' => 'location'],
                    ['label' => 'Role', 'field' => 'role'],
                    ['label' => 'Status', 'field' => 'assignment_status_text'],
                    ['label' => '', 'field' => 'buttons'],
                    ],
                'rows' => $volunteer_shifts,
                ];
        } else {
        }

        //
        // Check if approved roles specified
        //
        $blocks[] = [
            'type' => 'buttons',
            'class' => 'aligncenter',
            'items' => [
                ['url' => $base_url . '/shifts', 'text' => 'Volunteer for Shifts'],
                ],
            ];
    }


    //
    // Display the resources foreach festival
    //
    foreach($festivals as $festival) {
        if( !isset($festival['volunteer']) || $festival['volunteer']['status'] == 10 ) {
            continue;
        }
        //
        // Show any files for the volunteer
        //
        $strsql = "SELECT resources.id, "
            . "resources.name, "
            . "resources.resourcetype, "
            . "resources.resourcetype AS resourcetype_text, "
            . "resources.category, "
            . "resources.synopsis, "
            . "resources.url, "
            . "resources.org_filename, "
            . "resources.extension "
            . "FROM ciniki_musicfestival_volunteer_resources AS resources "
            . "WHERE resources.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "AND resources.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
            . "ORDER BY category, name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.volunteers', array(
            array('container'=>'categories', 'fname'=>'category', 
                'fields'=>array('name'=>'category'),
                ),
            array('container'=>'resources', 'fname'=>'id', 
                'fields'=>array('id', 'name', 'resourcetype', 'category', 'synopsis', 'url', 'org_filename', 'extension'),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $categories = isset($rc['categories']) ? $rc['categories'] : array();

        if( count($categories) > 0 ) {
            $blocks[] = array(
                'type' => 'title', 
                'title' => $festival['name'] . ' - Volunteer Resources',
                'level' => 2,
                );
            foreach($categories as $category) {
                if( isset($category['resources']) ) {
                    $html = '';
                    foreach($category['resources'] as $resource) {
                        if( $resource['resourcetype'] == 10 ) {
                            $html .= ($html != '' ? '<br/>' : '')
                                . "<a target='_blank' href='" . $resource['url'] . "'>" . $resource['name'] . "</a>";
                        } elseif( $resource['resourcetype'] == 30 ) {
                            $html .= ($html != '' ? '<br/>' : '')
                                . "<a target='_blank' href='" . $resource['url'] . "'>" . $resource['name'] . "</a>";
                        } elseif( $resource['resourcetype'] == 50 ) {
                            $html .= ($html != '' ? '<br/>' : '')
                                . "<a target='_blank' href='{$base_url}/{$festival['permalink']}/resource/" . urlencode($resource['org_filename']) . "'>" . $resource['name'] . "</a>";
                        }
                    }
                    $blocks[] = array(
                        'type' => 'text',
                        'title' => $category['name'],
                        'level' => 3,
                        'content' => $html,
                        );
                }
            }
        }
    }





//    $blocks[] = ['type'=>'html', 'html'=>'<pre>' . print_r($festivals, true) . '</pre>'];
        

    return array('stat'=>'ok', 'blocks'=>$blocks);



    if( isset($request['uri_split'][($request['cur_uri_pos']+3)]) 
        && $request['uri_split'][($request['cur_uri_pos']+3)] == 'shifts'
        ) {
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'wng', 'accountVolunteerShiftsProcess');
        return ciniki_musicfestivals_wng_accountVolunteerShiftsProcess($ciniki, $tnid, $request, [
            'festivals' => $festivals,
//            'volunteer' => $volunteer,
            ]);
    }

    //
    // Show the volunteer's assignments
    //
    if( $volunteer['status'] == 10 && (!isset($volunteer['shifts']) || count($volunteer['shifts']) == 0) ) {
        $blocks[] = [
            'type' => 'title',
            'title' => $festival['name'] . ' - My Upcoming Shifts',
            'level' => 2,
            ];
        $blocks[] = [
            'type' => 'msg',
            'level' => 'success',
            'content' => (isset($festival['volunteers-applied-msg']) && $festival['volunteers-applied-msg'] != '' 
                ? $festival['volunteers-applied-msg'] 
                : 'Thank you for applying to be a volunteer, your application is being reviewed.'),
            ];
    } else {
        if( !isset($volunteer['shifts']) || count($volunteer['shifts']) == 0 ) {
            $blocks[] = [
                'type' => 'title',
                'title' => $festival['name'] . ' - My Upcoming Shifts',
                'level' => 2,
                ];
            $blocks[] = [
                'type' => 'msg',
                'level' => 'warning',
                'content' => 'No upcoming shifts',
                ];
        } else {
            foreach($volunteer['shifts'] as $sid => $shift) {
                $permalink = ciniki_core_makePermalink($ciniki, $shift['role']);
                $volunteer['shifts'][$sid]['buttons'] = "<a class='button' href='{$base_url}/shifts/{$shift['uuid']}?back=profile'>Open</a>";
            }
            $blocks[] = [
                'type' => 'table',
                'title' => $festival['name'] . ' - My Upcoming Shifts',
                'columns' => [
                    ['label' => 'Date', 'field' => 'shift_date'],
                    ['label' => 'Time', 'field' => 'shift_times'],
                    ['label' => 'Location', 'field' => 'location'],
                    ['label' => 'Role', 'field' => 'role'],
                    ['label' => 'Status', 'field' => 'assignment_status_text'],
                    ['label' => '', 'field' => 'buttons'],
                    ],
                'rows' => $volunteer['shifts'],
                ];
        }

        //
        // Check if approved roles specified
        //
        if( isset($volunteer['approved_roles']) && $volunteer['approved_roles'] != '' ) {
            $blocks[] = [
                'type' => 'buttons',
                'class' => 'aligncenter',
                'items' => [
                    ['url' => $base_url . '/shifts', 'text' => 'Volunteer for Shifts'],
                    ],
                ];
        }
    }

    //
    // Show the profile details
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'wng', 'accountVolunteerProfileProcess');
    $rc = ciniki_musicfestivals_wng_accountVolunteerProfileProcess($ciniki, $tnid, $request, [
        'festival' => $festival,
        'volunteer' => $volunteer,
        'editable' => 'no',
        ]);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    if( isset($rc['blocks']) ) {
        foreach($rc['blocks'] as $block) {
            $blocks[] = $block;
        }
    }

    return array('stat'=>'ok', 'blocks'=>$blocks);
}
?>
