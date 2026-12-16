<?php
//
// Description
// ===========
// This method will return the provincial recommendations info for a festival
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
function ciniki_musicfestivals_provincials($ciniki) {

    //
    // Find all the required and optional arguments
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'prepareArgs');
    $rc = ciniki_core_prepareArgs($ciniki, 'no', array(
        'tnid'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Tenant'),
        'festival_id'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Festival'),
        'sections'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Sections'),
        'section_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Section'),
        'classes'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Classes'),
        'class_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Class'),
        'statuses'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Statuses'),
        'status'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Status'),
        'recommendations'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Submissions'),
        'recommendation_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Submission'),
        'entries'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Entries'),
        'results'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Results'),
        'adjudicators'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Adjudicators'),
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
    $rc = ciniki_musicfestivals_checkAccess($ciniki, $args['tnid'], 'ciniki.musicfestivals.provincials');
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

    //
    // Load the load festival and provincials festival info
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'provincialsFestivalMemberLoad');
    $rc = ciniki_musicfestivals_provincialsFestivalMemberLoad($ciniki, $args['tnid'], [
        'festival_id' => $args['festival_id'],
        ]);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $festival = $rc['festival'];
    $provincials_festival_id = $festival['provincial-festival-id'];
    $member = $rc['member'];
    $provincials_tnid = $member['tnid'];
    $provincials_name = $member['provincials_name'];

    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'festivalMaps');
    $rc = ciniki_musicfestivals_festivalMaps($ciniki, $provincials_tnid, $provincials_festival_id);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $provincials_maps = $rc['maps'];

    $rsp = array('stat'=>'ok', 'festival'=>$festival);
    
    //
    // Set up query restrictions
    //
    $status_sql = '';
    $section_sql = '';
    $class_sql = '';
    $recommendation_sql = '';
    if( isset($args['status']) && $args['status'] == '950' ) {
        $status_sql = "AND entries.position > 600 ";
    } elseif( isset($args['status']) && $args['status'] == '900' ) {
        $status_sql = "AND entries.position > 100 "
            . "AND entries.position < 600 "
            . "AND entries.status < 70 ";
    } elseif( isset($args['status']) && $args['status'] >= 70 ) {
        $status_sql = "AND entries.status = '" . ciniki_core_dbQuote($ciniki, $args['status']) . "' ";
    } elseif( isset($args['status']) && $args['status'] == '10' ) {
        $status_sql = "AND entries.status = '" . ciniki_core_dbQuote($ciniki, $args['status']) . "' "
            . "AND entries.position < 100 ";
    } elseif( isset($args['status']) && $args['status'] != '' && $args['status'] > 100 ) {
        $status_sql = "AND entries.status = '" . ciniki_core_dbQuote($ciniki, $args['status']) . "' ";
    } elseif( isset($args['status']) && $args['status'] != '' && $args['status'] > 0 ) {
        $status_sql = "AND entries.status = '" . ciniki_core_dbQuote($ciniki, $args['status']) . "' "
            . "AND entries.position < 100 ";
    }
    if( isset($args['section_id']) && $args['section_id'] > 0 ) {
        $section_sql = "AND recommendations.section_id = '" . ciniki_core_dbQuote($ciniki, $args['section_id']) . "' ";
        if( isset($args['class_id']) && $args['class_id'] > 0 ) {
            $class_sql = "AND entries.class_id = '" . ciniki_core_dbQuote($ciniki, $args['class_id']) . "' ";
        }
    }
    if( isset($args['recommendation_id']) && $args['recommendation_id'] > 0 ) {
        $recommendation_sql .= "AND recommendations.id = '" . ciniki_core_dbQuote($ciniki, $args['recommendation_id']) . "' ";
    }

    //
    // Load the sections
    //
    if( isset($args['sections']) && $args['sections'] == 'yes' ) {
        if( isset($args['recommendations']) && $args['recommendations'] == 'yes' ) {
            $strsql = "SELECT sections.id, "
                . "sections.name, "
                . "COUNT(recommendations.id) AS num_items "
                . "FROM ciniki_musicfestival_sections AS sections "
                . "LEFT JOIN ciniki_musicfestival_recommendations AS recommendations USE INDEX (festival_id) ON ("
                    . "sections.id = recommendations.section_id "
                    . "AND recommendations.member_id = '" . ciniki_core_dbQuote($ciniki, $member['id']) . "' "
                    . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                    . ") "
                . "WHERE sections.festival_id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . "GROUP BY sections.id "
                . "ORDER BY sections.sequence, sections.name, recommendations.id "
                . "";
        } else {
            $strsql = "SELECT sections.id, "
                . "sections.name, "
                . "COUNT(entries.id) AS num_items "
                . "FROM ciniki_musicfestival_sections AS sections "
                . "LEFT JOIN ciniki_musicfestival_recommendations AS recommendations USE INDEX (festival_id) ON ("
                    . "sections.id = recommendations.section_id "
                    . "AND recommendations.member_id = '" . ciniki_core_dbQuote($ciniki, $member['id']) . "' "
                    . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                    . ") "
                . "LEFT JOIN ciniki_musicfestival_recommendation_entries AS entries ON ("
                    . "recommendations.id = entries.recommendation_id "
                    . $status_sql
                    . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                    . ") "
                . "WHERE sections.festival_id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . "GROUP BY sections.id "
                . "ORDER BY sections.sequence, sections.name, recommendations.id, entries.id "
                . "";
        }
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'sections', 'fname'=>'id', 
                'fields'=>array('id', 'name', 'num_items')),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1403', 'msg'=>'Unable to load sections', 'err'=>$rc['err']));
        }
        $rsp['sections'] = isset($rc['sections']) ? $rc['sections'] : array();
        if( isset($args['results']) ) {
            array_unshift($rsp['sections'], ['id' => 0, 'name' => 'All']);
        }
        elseif( !isset($args['adjudicators']) ) { // Don't add totals when using to add recommendation
            $total = 0;
            foreach($rsp['sections'] as $sid => $section) {
                if( $section['num_items'] > 0 ) {
                    $rsp['sections'][$sid]['name'] .= ' (' . $section['num_items'] . ')';
                    $total += $section['num_items'];
                }
            }
            array_unshift($rsp['sections'], ['id' => 0, 'name' => 'All' . ($total > 0 ? " ({$total})" : '')]);
        }
    }

    //
    // Load the classes
    //
    if( isset($args['classes']) && $args['classes'] == 'yes' && isset($args['section_id']) && $args['section_id'] > 0 ) {
        $strsql = "SELECT classes.id, "
            . "classes.name, "
            . "IFNULL(COUNT(entries.id), '') AS num_items "
            . "FROM ciniki_musicfestival_categories AS categories "
            . "INNER JOIN ciniki_musicfestival_classes AS classes ON ("
                . "categories.id = classes.category_id "
                . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_recommendations AS recommendations USE INDEX (festival_id) ON ("
                . "recommendations.section_id = '" . ciniki_core_dbQuote($ciniki, $args['section_id']) . "' "
                . "AND recommendations.member_id = '" . ciniki_core_dbQuote($ciniki, $member['id']) . "' "
                . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_recommendation_entries AS entries ON ("
                . "recommendations.id = entries.recommendation_id "
                . "AND classes.id = entries.class_id "
                . $status_sql
                . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "WHERE categories.section_id = '" . ciniki_core_dbQuote($ciniki, $args['section_id']) . "' "
            . "AND categories.festival_id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
            . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
            . "GROUP BY classes.id "
            . "ORDER BY categories.sequence, categories.name, classes.sequence, classes.name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'classes', 'fname'=>'id', 
                'fields'=>array('id', 'name', 'num_items'),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1279', 'msg'=>'Unable to load sections', 'err'=>$rc['err']));
        }
        $rsp['classes'] = isset($rc['classes']) ? $rc['classes'] : array();
        $total = 0;
        foreach($rsp['classes'] as $cid => $class) {
            if( $class['num_items'] > 0 ) {
                $rsp['classes'][$cid]['name'] .= ' (' . $class['num_items'] . ')';
                $total += $class['num_items'];
            }
        }
        array_unshift($rsp['classes'], ['id' => 0, 'name' => 'All' . ($total > 0 ? " ({$total})" : '')]);
    }

    //
    // Load the statuses
    //
    if( isset($args['statuses']) && $args['statuses'] == 'yes' ) {
        //
        // Get the counts
        //
        $strsql = "SELECT IF( entries.position > 100 AND entries.position < 600 AND entries.status < 70, 900, IF(entries.position > 600, 950, entries.status)) AS status, "
            . "COUNT(entries.id) AS num_items "
            . "FROM ciniki_musicfestival_recommendations AS recommendations "
            . "INNER JOIN ciniki_musicfestival_recommendation_entries AS entries ON ("
                . "recommendations.id = entries.recommendation_id "
                . $class_sql
                . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "WHERE recommendations.festival_id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
            . "AND recommendations.member_id = '" . ciniki_core_dbQuote($ciniki, $member['id']) . "' "
            . $section_sql
            . "GROUP BY status "
            . "ORDER BY status "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQueryList2');
        $rc = ciniki_core_dbQueryList2($ciniki, $strsql, 'ciniki.musicfestivals', 'num_items');
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1280', 'msg'=>'Unable to load the list of ', 'err'=>$rc['err']));
        }
        $num_items = isset($rc['num_items']) ? $rc['num_items'] : array();
        $rsp['entry_statuses'] = [
            '0' => ['status' => '0', 'name' => 'All', 'num_items' => ''],
            '10' => ['status' => '10', 'name' => 'Recommended', 'num_items' => ''],
            '20' => ['status' => '20', 'name' => 'Issues', 'num_items' => ''],
            '30' => ['status' => '30', 'name' => 'Approved', 'num_items' => ''],
            '35' => ['status' => '35', 'name' => 'Invited', 'num_items' => ''],
            '40' => ['status' => '40', 'name' => 'Accepted', 'num_items' => ''],
            '45' => ['status' => '45', 'name' => 'Instructions Sent', 'num_items' => ''],
            '50' => ['status' => '50', 'name' => 'Registered', 'num_items' => ''],
            '70' => ['status' => '70', 'name' => 'Turned Down', 'num_items' => ''],
            '80' => ['status' => '80', 'name' => 'Already Recommended', 'num_items' => ''],
            '85' => ['status' => '85', 'name' => 'Ineligible', 'num_items' => ''],
            '90' => ['status' => '90', 'name' => 'Expired', 'num_items' => ''],
            '900' => ['status' => '900', 'name' => 'Alternates', 'num_items' => ''],
            '950' => ['status' => '950', 'name' => 'Former 1st/2nd/3rd', 'num_items' => ''],
            ];
        $total = 0;
        foreach($num_items as $status => $num) {
            if( isset($rsp['entry_statuses'][$status]['num_items']) ) {
                $rsp['entry_statuses'][$status]['num_items'] = $num;
            }
            $total += $num;
        }
        if( $total > 0 ) {
            $rsp['entry_statuses'][0]['num_items'] = $total;
        }
    }

    //
    // Load the submissions
    //
    if( isset($args['recommendations']) && $args['recommendations'] == 'yes' ) {
        $strsql = "SELECT recommendations.id, "
            . "recommendations.date_submitted, "
            . "DATE_FORMAT(recommendations.date_submitted, '%b %e, %Y') AS date_submitted_text, "
            . "recommendations.status, "
            . "recommendations.status AS status_text, "
            . "recommendations.adjudicator_name, "
            . "sections.name AS section_name "
            . "FROM ciniki_musicfestival_recommendations AS recommendations "
            . "INNER JOIN ciniki_musicfestival_sections AS sections ON ("
                . "recommendations.section_id = sections.id "
                . $section_sql
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "WHERE recommendations.member_id = '" . ciniki_core_dbQuote($ciniki, $member['id']) . "' "
            . "AND recommendations.festival_id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
            . "ORDER BY recommendations.status, recommendations.date_submitted DESC, section_name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'recommendations', 'fname'=>'id', 
                'fields'=>array(
                    'id', 'date_submitted', 'date_submitted_text', 'status', 'status_text', 'adjudicator_name', 'section_name',
                    ),
                'maps'=>array('status_text'=>$maps['recommendation']['status']),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1282', 'msg'=>'Unable to load submissions', 'err'=>$rc['err']));
        }
        $rsp['recommendations'] = isset($rc['recommendations']) ? $rc['recommendations'] : array();
        array_unshift($rsp['recommendations'], ['id' => 0, 'section_name' => 'All']);
    }

    //
    // Get the entries
    //
    if( isset($args['entries']) && $args['entries'] == 'yes' ) {
        $strsql = "SELECT entries.id, "
            . "entries.recommendation_id, "
            . "entries.status, "
            . "entries.status AS status_text, "
            . "entries.name, "
            . "entries.position, "
            . "entries.position AS position_text, "
            . "entries.mark, "
            . "entries.provincials_reg_id, "
            . "entries.local_reg_id, "
            . "entries.dt_invite_sent, "
            . "recommendations.date_submitted, "
            . "recommendations.adjudicator_name, "
            . "sections.name AS section_name, "
            . "categories.name AS category_name, "
            . "classes.name AS class_name, "
            . "CONCAT_WS(' - ', classes.code, classes.name) AS class, "
            . "IFNULL(registrations.status, '') AS reg_status, "
            . "IFNULL(registrations.status, '') AS reg_status_text "
            . "FROM ciniki_musicfestival_recommendations AS recommendations "
            . "INNER JOIN ciniki_musicfestival_recommendation_entries AS entries ON ("
                . "recommendations.id = entries.recommendation_id "
                . $class_sql
                . $status_sql
                . "AND entries.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_classes AS classes ON ("
                . "entries.class_id = classes.id "
                . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_categories AS categories ON ("
                . "classes.category_id = categories.id "
                . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_sections AS sections ON ("
                . "categories.section_id = sections.id "
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_registrations AS registrations ON ("
                . "entries.provincials_reg_id = registrations.id "
                . "AND registrations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "WHERE recommendations.festival_id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
            . "AND recommendations.member_id = '" . ciniki_core_dbQuote($ciniki, $member['id']) . "' "
            . $recommendation_sql
            . $section_sql
            . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
//            . "ORDER BY recommendations.date_submitted DESC, sections.sequence, sections.name, categories.sequence, categories.name, classes.sequence, classes.name, entries.position "
            . "ORDER BY classes.code, classes.name, entries.position, entries.name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'entries', 'fname'=>'id', 
                'fields'=>array('id', 'recommendation_id', 'status', 'status_text', 'name', 'position', 'position_text', 'mark', 
                    'provincials_reg_id', 'local_reg_id', 'date_submitted', 'date_invited'=>'dt_invite_sent',
                    'section_name', 'category_name', 'class', 'class_name', 'reg_status', 'reg_status_text', 'adjudicator_name',
                    ),
                'utctotz'=>array(
                    'date_invited' => array('timezone'=>$intl_timezone, 'format'=>'M j - g:i A'),
                    ),
                'maps'=>array(
                    'status_text'=>$maps['recommendationentry']['status'],
                    'position_text'=>$maps['recommendationentry']['position_shortname'],
                    'reg_status_text'=>$provincials_maps['registration']['status'],
                    ),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1281', 'msg'=>'Unable to load entries', 'err'=>$rc['err']));
        }
        $rsp['entries'] = isset($rc['entries']) ? $rc['entries'] : array();
        $rsp['num_approved'] = 0;
        $rsp['num_accepted'] = 0;
        $rsp['num_instructionssent'] = 0;
        foreach($rsp['entries'] as $eid => $entry) {
//            if( $entry['position'] > 100 && $entry['position'] < 600 ) {
//                $rsp['entries'][$eid]['status_text'] .= ' - Alternate';
//            }
            if( $entry['status'] == 30 && $entry['position'] < 100 ) {
                $rsp['num_approved']++;
            } elseif( $entry['status'] == 40 && $entry['position'] < 100 ) {
                $rsp['num_accepted']++;
            } elseif( $entry['status'] == 45 && $entry['position'] < 100 ) {
                $rsp['num_instructionssent']++;
            }
            if( isset($args['output']) && in_array($args['output'], ['excel', 'pdf']) ) {
                if( $entry['status'] == 35 ) {
                    $rsp['entries'][$eid]['status_text'] .= ' - ' . $entry['date_invited'];
                } elseif( $entry['status'] == 50 && $entry['reg_status_text'] != '' ) {
                    $rsp['entries'][$eid]['status_text'] .= ' - ' . $entry['reg_status_text'];
                }
            }
        }
        if( isset($args['output']) && $args['output'] == 'excel' ) {
            //
            // Generate XLS of recommendations
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsExcel');
            $rc = ciniki_musicfestivals_templates_memberRecommendationsExcel($ciniki, $provincials_tnid, [
                'festival_id' => $provincials_festival_id,
                'member_id' => $member['id'],
                'recommendations' => $rsp['entries'],
                ]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }

            //
            // Output the excel file
            //
            $filename = "{$member['name']} - {$festival['name']} - Recommendations";
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment;filename="' . $filename . '.xls"');
            header('Cache-Control: max-age=0');
            
            $objWriter = PHPExcel_IOFactory::createWriter($rc['excel'], 'Excel5');
            $objWriter->save('php://output');

            return array('stat'=>'exit');
        } 
        elseif( isset($args['output']) && $args['output'] == 'pdf' ) {
            //
            // Generate PDF of recommendations
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsPDF');
            $rc = ciniki_musicfestivals_templates_memberRecommendationsPDF($ciniki, $provincials_tnid, [
                'festival_id' => $provincials_festival_id,
                'title' => $member['name'],
                'subtitle' => $member['provincials_name'] . ' - Recommendations',
                'recommendations' => $rsp['entries'],
                ]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }

            //
            // Output the pdf file
            //
            $filename = "{$member['name']} - {$festival['name']} - Recommendations";
            header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
            header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Content-Type: application/pdf');
            header('Cache-Control: max-age=0');

            $rc['pdf']->Output($filename . '.pdf', 'I');
            return array('stat'=>'exit');
        }
    }

    //
    // Get the results
    //
    if( isset($args['results']) && $args['results'] == 'yes' ) {
        $strsql = "SELECT registrations.id, "
            . "registrations.status, "
            . "registrations.status AS status_text, "
            . "registrations.display_name, "
            . "registrations.participation, "
            . "registrations.placement, "
            . "registrations.finals_placement, "
            . "classes.name AS class_name, "
            . "CONCAT_WS(' - ', classes.code, classes.name) AS class, "
            . "divisions.flags AS division_flags, "
            . "ssections.flags AS section_flags "
            . "FROM ciniki_musicfestival_registrations AS registrations "
            . "INNER JOIN ciniki_musicfestival_classes AS classes ON ("
                . "registrations.class_id = classes.id "
                . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") ";
        if( isset($args['section_id']) && $args['section_id'] > 0 ) {
            $strsql .= "INNER JOIN ciniki_musicfestival_categories AS categories ON ("
                . "classes.category_id = categories.id "
                . "AND categories.section_id = '" . ciniki_core_dbQuote($ciniki, $args['section_id']) . "' "
                . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") ";
        }
        $strsql .= "LEFT JOIN ciniki_musicfestival_schedule_timeslots AS timeslots ON ("
                . "registrations.timeslot_id = timeslots.id "
                . "AND timeslots.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_schedule_divisions AS divisions ON ("
                . "timeslots.sdivision_id = divisions.id "
                . "AND divisions.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_schedule_sections AS ssections ON ("
                . "divisions.ssection_id = ssections.id "
                . "AND ssections.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . ") "
            . "WHERE registrations.member_id = '" . ciniki_core_dbQuote($ciniki, $member['id']) . "' "
            . "AND registrations.festival_id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
            . "AND registrations.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
            . "ORDER BY classes.name, registrations.display_name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'registrations', 'fname'=>'id', 
                'fields'=>array( 'id', 'display_name', 'status', 'participation', 'class', 'class_name', 
                    'division_flags', 'section_flags', 
                    'placement', 'finals_placement', 'status', 'status_text', 
                    ),
                'maps'=>array('status_text'=>$maps['registration']['status']),
                ),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1011', 'msg'=>'Unable to load registrations', 'err'=>$rc['err']));
        }
        $registrations = isset($rc['registrations']) ? $rc['registrations'] : array();

        foreach($registrations as $rid => $reg) {
            //
            // If results have been released on the website
            //
            $registrations[$rid]['result'] = '';
            if( (($reg['section_flags']&0x20) == 0x20 || ($reg['division_flags']&0x20) == 0x20) ) {
                $registrations[$rid]['result'] = $reg['placement'];
                if( $reg['finals_placement'] != '' ) {
                    $registrations[$rid]['result'] .= ($registrations[$rid]['result'] != '' ? ' - ' : '') . $reg['finals_placement'];
                }
            }
            if( $reg['status'] >= 70 ) {
                $registrations[$rid]['result'] = $reg['status_text'];
            }
        }
        uasort($registrations, function($a, $b) {
            if( $a['class_name'] != $b['class_name'] ) {
                return strnatcmp($a['class_name'], $b['class_name']);
            }
            if( $a['result'] != $b['result'] ) {
                return strnatcmp($a['result'], $b['result']);
            }
            if( $a['display_name'] != $b['display_name'] ) {
                return strnatcasecmp($a['display_name'], $b['display_name']);
            }
            });
        if( isset($args['output']) && $args['output'] == 'excel' ) {
            //
            // Load provincials festival
            //
            $strsql = "SELECT festivals.id, "
                . "festivals.name "
                . "FROM ciniki_musicfestivals AS festivals "
                . "WHERE festivals.id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
                . "AND festivals.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . "";
            $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'festival');
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1612', 'msg'=>'Unable to load festival', 'err'=>$rc['err']));
            }
            if( !isset($rc['festival']) ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1613', 'msg'=>'Unable to find requested festival'));
            }
            $provincials_festival = $rc['festival'];
            
            //
            // Generate XLS of registrations
            //
            $sheets = [
                'results' => [
                    'label' => 'Results',
                    'columns' => [
                        ['label' => 'Class', 'field' => 'class'],
                        ['label' => 'Competitor', 'field' => 'display_name'],
                        ['label' => 'Results', 'field' => 'result'],
                        ],
                    'rows' => $registrations,
                    ],
                ];
            ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'excelGenerate');
            return ciniki_core_excelGenerate($ciniki, $args['tnid'], [
                'sheets' => $sheets,
                'download' => 'yes', 
                'format' => 'xls',
                'filename' => "{$member['name']} - {$provincials_festival['name']} - Results.xls",
                ]);
        }
        if( isset($args['output']) && $args['output'] == 'pdf' ) {
            //
            // Load provincials festival
            //
            $strsql = "SELECT festivals.id, "
                . "festivals.name "
                . "FROM ciniki_musicfestivals AS festivals "
                . "WHERE festivals.id = '" . ciniki_core_dbQuote($ciniki, $provincials_festival_id) . "' "
                . "AND festivals.tnid = '" . ciniki_core_dbQuote($ciniki, $provincials_tnid) . "' "
                . "";
            $rc = ciniki_core_dbHashQuery($ciniki, $strsql, 'ciniki.musicfestivals', 'festival');
            if( $rc['stat'] != 'ok' ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1615', 'msg'=>'Unable to load festival', 'err'=>$rc['err']));
            }
            if( !isset($rc['festival']) ) {
                return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1616', 'msg'=>'Unable to find requested festival'));
            }
            $provincials_festival = $rc['festival'];
            
            //
            // Generate PDF of registrations
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberResultsPDF');
            $rc = ciniki_musicfestivals_templates_memberResultsPDF($ciniki, $provincials_tnid, [
                'festival_id' => $provincials_festival_id,
                'title' => $member['name'],
                'subtitle' => $provincials_festival['name'] . ' - Results',
                'registrations' => $registrations,
                ]);
            if( $rc['stat'] != 'ok' ) {
                error_log('ERR: Unable to generate local festival results pdf');
                $blocks[] = array(
                    'type' => 'msg', 
                    'level' => 'error',
                    'content' => 'Unable to create PDF file, please contact us for help.',
                    );
                return array('stat'=>'ok', 'blocks'=>$blocks);
            }
            //
            // Output the excel file
            //
            $filename = "{$member['name']} - {$provincials_festival['name']} - Results";
            header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
            header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Content-Type: application/pdf');
            header('Cache-Control: max-age=0');

            $rc['pdf']->Output($filename . '.pdf', 'I');
            return array('stat'=>'exit');
        }
        $rsp['results'] = array_values($registrations);

        if( isset($args['output']) && $args['output'] == 'excel' ) {
            //
            // Generate XLS of recommendations
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsExcel');
            $rc = ciniki_musicfestivals_templates_memberRecommendationsExcel($ciniki, $args['tnid'], [
                'festival_id' => $args['festival_id'],
                'member_id' => $member['id'],
                'recommendations' => $rsp['entries'],
                ]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }

            //
            // Output the excel file
            //
            $filename = "{$member['name']} - {$festival['name']} - Recommendations";
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment;filename="' . $filename . '.xls"');
            header('Cache-Control: max-age=0');
            
            $objWriter = PHPExcel_IOFactory::createWriter($rc['excel'], 'Excel5');
            $objWriter->save('php://output');

            return array('stat'=>'exit');
        } 
        elseif( isset($args['output']) && $args['output'] == 'pdf' ) {
            //
            // Generate PDF of recommendations
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsPDF');
            $rc = ciniki_musicfestivals_templates_memberRecommendationsPDF($ciniki, $args['tnid'], [
                'festival_id' => $args['festival_id'],
                'title' => $member['name'],
                'subtitle' => $festival['name'] . ' - Recommendations',
                'recommendations' => $rsp['entries'],
                ]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }

            //
            // Output the pdf file
            //
            $filename = "{$member['name']} - {$festival['name']} - Recommendations";
            header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
            header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Content-Type: application/pdf');
            header('Cache-Control: max-age=0');

            $rc['pdf']->Output($filename . '.pdf', 'I');
            return array('stat'=>'exit');
        }

        if( isset($args['output']) && $args['output'] == 'excel' ) {
            //
            // Generate XLS of recommendations
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsExcel');
            $rc = ciniki_musicfestivals_templates_memberRecommendationsExcel($ciniki, $args['tnid'], [
                'festival_id' => $args['festival_id'],
                'member_id' => $member['id'],
                'recommendations' => $rsp['entries'],
                ]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }

            //
            // Output the excel file
            //
            $filename = "{$member['name']} - {$festival['name']} - Recommendations";
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment;filename="' . $filename . '.xls"');
            header('Cache-Control: max-age=0');
            
            $objWriter = PHPExcel_IOFactory::createWriter($rc['excel'], 'Excel5');
            $objWriter->save('php://output');

            return array('stat'=>'exit');
        } 
        elseif( isset($args['output']) && $args['output'] == 'pdf' ) {
            //
            // Generate PDF of recommendations
            //
            ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsPDF');
            $rc = ciniki_musicfestivals_templates_memberRecommendationsPDF($ciniki, $args['tnid'], [
                'festival_id' => $args['festival_id'],
                'title' => $member['name'],
                'subtitle' => $festival['name'] . ' - Recommendations',
                'recommendations' => $rsp['entries'],
                ]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }

            //
            // Output the pdf file
            //
            $filename = "{$member['name']} - {$festival['name']} - Recommendations";
            header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
            header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');
            header('Content-Type: application/pdf');
            header('Cache-Control: max-age=0');

            $rc['pdf']->Output($filename . '.pdf', 'I');
            return array('stat'=>'exit');
        }
    }

    //
    // Get the adjudicators
    //
    if( isset($args['adjudicators']) && $args['adjudicators'] == 'yes' ) {
        $strsql = "SELECT adjudicators.id, "
            . "customers.display_name "
            . "FROM ciniki_musicfestival_adjudicators AS adjudicators "
            . "INNER JOIN ciniki_customers AS customers ON ("
                . "adjudicators.customer_id = customers.id "
                . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "WHERE adjudicators.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "AND adjudicators.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . "ORDER BY customers.display_name "
            . "";
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'adjudicators', 'fname'=>'id', 'fields'=>array('id', 'name'=>'display_name')),
            ));
        if( $rc['stat'] != 'ok' ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1285', 'msg'=>'Unable to load adjudicators', 'err'=>$rc['err']));
        }
        $rsp['adjudicators'] = isset($rc['adjudicators']) ? $rc['adjudicators'] : array();
    }

    return $rsp;
}
?>
