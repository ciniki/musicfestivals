<?php
//
// Description
// -----------
// This function will check for registrations in the music festivals
//
// Arguments
// ---------
//
// Returns
// -------
//
function ciniki_musicfestivals_wng_registrationFormGenerate(&$ciniki, $tnid, &$request, $args) {

    ciniki_core_loadMethod($ciniki, 'ciniki', 'wng', 'private', 'contentProcess');

    if( !isset($ciniki['tenant']['modules']['ciniki.musicfestivals']) ) {
        return array('stat'=>'404', 'err'=>array('code'=>'ciniki.musicfestivals.341', 'msg'=>"I'm sorry, the page you requested does not exist."));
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
    
    //
    // Make sure a festival was specified
    //
    if( !isset($args['festival']['id']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.342', 'msg'=>"No festival specified"));
    }
    $festival = $args['festival'];

    //
    // Make sure competitors where passed in arguments
    //
    if( !isset($args['competitors']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.344', 'msg'=>"No competitors specified"));
    }
    $competitors = $args['competitors'];

    //
    // Make sure teachers where passed in arguments
    //
    if( !isset($args['teachers']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.345', 'msg'=>"No teachers specified"));
    }
    $teachers = $args['teachers'];

    //
    // Make sure teachers where passed in arguments
    //
    if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x8000) ) {
        if( !isset($args['accompanists']) ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.591', 'msg'=>"No accompanists specified"));
        }
        $accompanists = $args['accompanists'];
    }

    if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x010000) ) {
        if( !isset($args['members']) ) {
            return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.658', 'msg'=>"No local festivals specified"));
        }
        $members = $args['members'];
    }

    //
    // Make sure registration where passed in arguments
    //
    if( !isset($args['registration']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.349', 'msg'=>"No registration specified"));
    }
    $registration = $args['registration'];

    //
    // Make sure customer type is passed
    //
    if( !isset($args['customer_type']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.350', 'msg'=>"No customer type specified"));
    }
    $customer_type = $args['customer_type'];

    //
    // Make sure customer specified
    //
    if( !isset($args['customer_id']) || $args['customer_id'] == '' || $args['customer_id'] < 1 ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.347', 'msg'=>"No customer specified"));
    }

    //
    // Load the sections and classes
    //
    $strsql = "SELECT sections.id AS section_id, "
        . "sections.name AS section_name, "
        . "sections.flags AS section_flags, "
        . "sections.live_end_dt, "
        . "sections.virtual_end_dt, "
        . "sections.titles_end_dt, "
        . "sections.upload_end_dt, "
        . "sections.latefees_start_amount, "
        . "sections.latefees_daily_increase, "
        . "sections.latefees_days, "
        . "sections.scheduling_request_title, "
        . "sections.scheduling_request_intro, "
        . "sections.scheduling_request_times, "
        . "categories.name AS category_name, "
        . "classes.id AS class_id, "
        . "classes.uuid AS class_uuid, "
        . "classes.code AS class_code, "
        . "classes.name AS class_name, "
        . "CONCAT_WS(' - ', sections.name, classes.code, classes.name) AS sectionclassname, "
        . "classes.flags AS class_flags, "
        . "classes.feeflags, "
        . "classes.questionflags, "
        . "classes.titleflags, "
        . "classes.tlflags, "
        . "classes.min_competitors, "
        . "classes.max_competitors, "
        . "classes.min_titles, "
        . "classes.max_titles, "
        . "classes.title_label, "
        . "classes.opus_label, "
        . "classes.movements_label, "
        . "classes.musical_label, "
        . "classes.composer_label, "
        . "classes.arranger_label, "
        . "classes.source_label, "
        . "classes.artwork_label, "
        . "classes.document_label, "
        . "classes.word_line_count_label, "
        . "classes.earlybird_fee, "
        . "classes.fee, "
        . "classes.virtual_fee, "
        . "classes.earlybird_plus_fee, "
        . "classes.plus_fee, "
        . "classes.synopsis, "
        . "classes.options "
        . "FROM ciniki_musicfestival_sections AS sections "
        . "INNER JOIN ciniki_musicfestival_categories AS categories ON ("
            . "categories.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
            . "AND sections.id = categories.section_id "
            . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") "
        . "INNER JOIN ciniki_musicfestival_classes AS classes ON ("
            . "classes.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
            . "AND categories.id = classes.category_id "
            . "AND (classes.flags&0x01) = 0x01 "
            . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") "
        . "WHERE sections.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
        . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "AND (sections.flags&0x01) = 0 "
        . "ORDER BY sections.sequence, sections.name, categories.sequence, categories.name, classes.sequence, classes.name "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'sections', 'fname'=>'section_id', 
            'fields'=>array('id'=>'section_id', 'name'=>'section_name', 'flags'=>'section_flags',
                'live_end_dt', 'virtual_end_dt', 'titles_end_dt', 'upload_end_dt',
                'latefees_start_amount', 'latefees_daily_increase', 'latefees_days',
                'scheduling_request_title', 'scheduling_request_intro', 'scheduling_request_times',
                ),
            ),
        array('container'=>'classes', 'fname'=>'class_id', 
            'fields'=>array('id'=>'class_id', 'uuid'=>'class_uuid', 'category_name', 'code'=>'class_code', 
                'name'=>'class_name', 'sectionclassname', 'flags'=>'class_flags', 'feeflags', 'questionflags', 'titleflags', 'tlflags',
                    'min_competitors', 'max_competitors', 
                    'min_titles', 'max_titles', 
                    'title_label', 'opus_label', 'movements_label', 'musical_label', 'composer_label', 'arranger_label', 'source_label', 
                    'artwork_label', 'document_label', 'word_line_count_label',
                    'earlybird_fee', 'fee', 
                    'vfee' => 'virtual_fee', 'earlybird_plus_fee', 'plus_fee', 'synopsis', 'options',
                    ),
            ),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.299', 'msg'=>'Unable to load ', 'err'=>$rc['err']));
    }
    $sections = isset($rc['sections']) ? $rc['sections'] : array();


    //
    // Build the list of classes and find selected class
    //
//    $classes_2c = array();  // Class id's with 2 competitors
//    $classes_3c = array();  // Class id's with 3 competitors
//    $classes_4c = array();  // Class id's with 4 competitors
//    $classes_5c = array();  // Class id's with 5 competitors
    $js_classes = [];  // Class array that will be in javascript: flags, min_titles, max_titles
    $js_sections = [];  // Class array that will be in javascript: flags, min_titles, max_titles
    $live_prices = [];
    $plus_prices = [];
    $virtual_prices = [];
    $max_sr_times = 0;
    $virtual_only = [];    // Used when virtual option but not virtual pricing
    $questions = 0;
    $now = new DateTime('now', new DateTimezone('UTC'));
    $tlflags = 0;
    foreach($sections as $sid => $section) {
        // Set default to current festival
        $section_live = $festival['live'] == 'yes' ? 'yes' : 'no';
        $section_virtual = $festival['virtual'] == 'yes' ? 'yes' : 'no';
        $section_edit = $festival['edit'] == 'yes' ? 'yes' : 'no';
        $section_upload = $festival['upload'] == 'yes' ? 'yes' : 'no';
        $js_sections[$sid] = [
            'f' => $section['flags'],
            ];
        if( isset($festival['registration-scheduling-requests']) && $festival['registration-scheduling-requests'] == 'yes' ) {
            if( ($section['flags']&0x0200) == 0x0200 && $section['scheduling_request_title'] != '' ) {
                if( $section['scheduling_request_times'] != '' ) {
                    $times = preg_split("/\r\n|\n|\r/", $section['scheduling_request_times']);
                    foreach($times as $tid => $time) {  
                        $times[$tid] = trim($time);
                        if( $times[$tid] == '' ) {
                            unset($times[$tid]);
                        }
                    }
                    if( count($times) > 0 ) {
                        $js_sections[$sid]['srt'] = $times;
                        $sections[$sid]['sr_times'] = $times;
                        if( count($times) > $max_sr_times ) {
                            $max_sr_times = count($times);
                        }
                    }
                }
                $js_sections[$sid]['srh'] = $section['scheduling_request_title'];
                if( isset($section['scheduling_request_intro']) && $section['scheduling_request_intro'] != '' ) {
                    $rc = ciniki_wng_contentProcess($ciniki, $tnid, $request, $section['scheduling_request_intro']);
                    if( $rc['stat'] == 'ok' ) {
                        $js_sections[$sid]['sri'] = $rc['content'];
                    }
                }
            }
        }
        if( ($festival['flags']&0x08) == 0x08 ) {
            if( $section['live_end_dt'] != '0000-00-00 00:00:00' ) {
                $section_live_dt = new DateTime($section['live_end_dt'], new DateTimezone('UTC'));
                if( $section_live_dt < $now ) {
                    $section_live = 'no';
                } else {
                    $section_live = 'yes';
                }
            }
            if( $section['virtual_end_dt'] != '0000-00-00 00:00:00' ) {
                $section_virtual_dt = new DateTime($section['virtual_end_dt'], new DateTimezone('UTC'));
                if( $section_virtual_dt < $now ) {
                    $section_virtual = 'no';
                } else {
                    $section_virtual = 'yes';
                }
            }
            if( $section['titles_end_dt'] != '0000-00-00 00:00:00' ) {
                $section_edit_dt = new DateTime($section['titles_end_dt'], new DateTimezone('UTC'));
                if( $section_edit_dt < $now ) {
                    $section_edit = 'no';
                } else {
                    $section_edit = 'yes';
                }
            }
            if( $section['upload_end_dt'] != '0000-00-00 00:00:00' ) {
                $section_upload_dt = new DateTime($section['upload_end_dt'], new DateTimezone('UTC'));
                if( $section_upload_dt < $now ) {
                    $section_upload = 'no';
                } else {
                    $section_upload = 'yes';
                }
            }
        }
        //
        // Check for latefees applying to section
        //
        if( $section_live == 'no' && ($section['flags']&0x30) > 0  && $section['latefees_days'] > 0 ) {
            if( ($festival['flags']&0x08) == 0x08 && $section['live_end_dt'] != '0000-00-00 00:00:00' ) {
                $section_live_dt = new DateTime($section['live_end_dt'], new DateTimezone('UTC'));
            } else {
                $section_live_dt = clone $festival['live_end_dt'];
            }
            $interval = $section_live_dt->diff($now);
            $section_live_dt->add(new DateInterval("P{$section['latefees_days']}D"));
            if( $section_live_dt > $now ) {      // is within latefees_days
                $section_live = 'yes';
                $sections[$sid]['live_days_past'] = $interval->format('%d');
                $sections[$sid]['live_latefees'] = $section['latefees_start_amount']
                    + ($section['latefees_daily_increase'] * $sections[$sid]['live_days_past']);
            }
        }
        if( $section_virtual == 'no' && ($festival['flags']&0x06) > 0 && ($section['flags']&0x30) > 0  && $section['latefees_days'] > 0 ) {
            if( ($festival['flags']&0x08) == 0x08 && $section['virtual_end_dt'] != '0000-00-00 00:00:00' ) {
                $section_virtual_dt = new DateTime($section['virtual_end_dt'], new DateTimezone('UTC'));
            } else {
                $section_virtual_dt = clone $festival['virtual_end_dt'];
            }
            $interval = $section_virtual_dt->diff($now);
            $section_virtual_dt->add(new DateInterval("P{$section['latefees_days']}D"));
            if( $section_virtual_dt > $now ) {      // is within latefees_days
                $section_virtual = 'yes';
                $sections[$sid]['virtual_days_past'] = $interval->format('%d');
                $sections[$sid]['virtual_latefees'] = $section['latefees_start_amount']
                    + ($section['latefees_daily_increase'] * $sections[$sid]['virtual_days_past']);
            }
        }

        $sections[$sid]['edit'] = $section_edit;
        $sections[$sid]['upload'] = $section_upload;
        if( isset($section['classes']) ) {
            foreach($section['classes'] as $cid => $section_class) {
                $rc = ciniki_wng_contentProcess($ciniki, $tnid, $request, $section_class['synopsis']);
                if( $rc['stat'] == 'ok' ) {
                    $section_class['synopsis'] = $rc['content'];
                    $sections[$sid]['classes'][$cid]['synopsis'] = $rc['content'];
                }
                //
                // Add fee to synopsis
                //
                if( ($festival['flags']&0x14) == 0 // NO Virtual or Adjudication Plus
                    || (($festival['flags']&0x06) == 0x06 && ($section_class['feeflags']&0x0a) < 0x0a)   // Virtual pricing but only one price for this class
                    ) {  
                    $fee_label = '';
                    if( isset($args['display']) && $args['display'] == 'view' ) {
                        $fee_label = '<p><strong>Fee:</strong> $' . number_format($registration['fee'], 2) . '</p>';
                    } elseif( ($festival['flags']&0x20) == 0x20 // Festival Earlybird
                        && $festival['earlybird'] == 'yes' && $section_live == 'yes' && $section_class['earlybird_fee'] > 0 
                        ) {
                        $fee_label = '<p><strong>Fee:</strong> $' . number_format($section_class['earlybird_fee'], 2) . '</p>';
                    } elseif( ($section_class['feeflags']&0x08) == 0x08 ) { // Virtual price
                        $fee_label = '<p><strong>Fee:</strong> $' . number_format($section_class['vfee'], 2) . '</p>';
                    } else {
                        $fee_label = '<p><strong>Fee:</strong> $' . number_format($section_class['fee'], 2) . '</p>';
                    }
                    if( $fee_label != '' ) {
                        $section_class['synopsis'] .= $fee_label;
                        $sections[$sid]['classes'][$cid]['synopsis'] .= $fee_label;
                    }
                }
                $js_classes[$cid] = array(
                    'f' => $section_class['flags'],
                    'ff' => $section_class['feeflags'],
                    'qf' => $section_class['questionflags'],
                    'tf' => $section_class['titleflags'],
                    'lf' => $section_class['tlflags'],
                    'mic' => $section_class['min_competitors'],
                    'mac' => $section_class['max_competitors'],
                    'mit' => $section_class['min_titles'],
                    'mat' => $section_class['max_titles'],
                    's' => $section_class['synopsis'],
                    );
                if( $section_class['tlflags'] > 0 ) {   
                    $tlflags |= $section_class['tlflags'];
                }
                if( ($section_class['flags']&0x10) == 0x10 ) {
                    $js_classes[$cid]['opt'] = [];
                    if( isset($section_class['options']) && $section_class['options'] != '' ) {
                        $js_classes[$cid]['opt'] = json_decode($section_class['options'], true);
                    }
                }
                if( $section_class['questionflags'] > 0 ) {
                    $questions |= $section_class['questionflags'];
                }

                //
                // Check for custom labels
                //
                foreach(['title', 'opus', 'movements', 'musical', 'composer', 'arranger', 'source', 'artwork', 'document', 'word_line_count'] as $field) {
                    if( isset($section_class["{$field}_label"]) && $section_class["{$field}_label"] != '' ) {
                        if( $field == 'artwork' ) {
                            $js_classes[$cid]["atL"] = $section_class["{$field}_label"];
                        } else {
                            $js_classes[$cid]["{$field[0]}{$field[1]}L"] = $section_class["{$field}_label"];
                        }
                    }
                }

                //
                // Check syllabus class name format
                //
                if( $section_class['code'] != '' ) {
                    if( ($festival['flags']&0x0100) == 0x0100 ) {
                        $sections[$sid]['classes'][$cid]['codename'] = $section_class['code'] . ' - ' . $section_class['category_name'] . ' - ' . $section_class['name'];
                    } else {
                        $sections[$sid]['classes'][$cid]['codename'] = $section_class['code'] . ' - ' . $section_class['name'];
                    }
                }
                elseif( ($festival['flags']&0x0100) == 0x0100 ) {
                    $section['classes'][$cid]['name'] = $section_class['category_name'] . ' - ' . $section_class['name'];
                }
                if( isset($_GET['cl']) && $_GET['cl'] == $section_class['uuid'] ) {
                    $selected_sid = $sid;
                    $selected_cid = $cid;
                }
                if( isset($festival['registration-class-participation'])
                    && $festival['registration-class-participation'] == 'after-class'
                    ) {
                    $participation_label = '';
                    if( ($section_class['feeflags']&0x01) == 0x01 && $festival['earlybird'] == 'yes' ) {
                        $participation_label = 'Earlybird Live';
                    } elseif( ($section_class['feeflags']&0x02) == 0x02 ) {
                        $participation_label = 'Live';
                    }
                    if( ($section_class['feeflags']&0x08) == 0x08 ) {
                        $participation_label = ($participation_label != '' ? '/' : '') . 'Virtual';
                    }
                    if( $participation_label != '' ) {
                        $sections[$sid]['classes'][$cid]['codename'] .= " ({$participation_label})";
                    }
                }

                //
                // Check for valid sections and options when not in view mode for the form.
                //
                if( $args['display'] != 'view' ) {
                    // Adjudication Plus
                    if( ($festival['flags']&0x10) == 0x10 ) {
                        if( $festival['earlybird'] == 'yes' && $section_live == 'yes' && $section_class['earlybird_fee'] > 0 ) {
                            $live_prices[$cid] = '$' . number_format($section_class['earlybird_fee'], 2);
                            $sections[$sid]['classes'][$cid]['live_fee'] = $section_class['earlybird_fee'];
                            if( ($section_class['feeflags']&0x10) == 0x10 ) { 
                                $plus_prices[$cid] = '$' . number_format($section_class['earlybird_plus_fee'], 2);
                                $sections[$sid]['classes'][$cid]['plus_fee'] = $section_class['earlybird_plus_fee'];
                            }
                        } elseif( $festival['live'] == 'yes' && $section_live == 'yes' && $section_class['fee'] > 0 ) {
                            $live_prices[$cid] = '$' . number_format($section_class['fee'], 2);
                            $sections[$sid]['classes'][$cid]['live_fee'] = $section_class['fee'];
                            if( ($section_class['feeflags']&0x20) == 0x20 ) { 
                                $plus_prices[$cid] = '$' . number_format($section_class['plus_fee'], 2);
                                $sections[$sid]['classes'][$cid]['plus_fee'] = $section_class['plus_fee'];
                            }
                        }
                    }
                    // Virtual option(0x02) and virtual pricing(0x04) set for festival 
                    else if( ($festival['flags']&0x06) == 0x06 ) {
                        if( $festival['earlybird'] == 'yes' && $section_live == 'yes' && ($section_class['feeflags']&0x01) == 0x01 ) {
                            $live_prices[$cid] = '$' . number_format($section_class['earlybird_fee'], 2);
                            $sections[$sid]['classes'][$cid]['live_fee'] = $section_class['earlybird_fee'];
                        } elseif( $festival['live'] == 'yes' && $section_live == 'yes' && ($section_class['feeflags']&0x02) == 0x02 ) {
                            $live_prices[$cid] = '$' . number_format($section_class['fee'], 2);
                            $sections[$sid]['classes'][$cid]['live_fee'] = $section_class['fee'];
                        } elseif( $festival['live'] == 'sections' && $section_live == 'yes' && ($section_class['feeflags']&0x02) == 0x02 ) {
                            $live_prices[$cid] = '$' . number_format($section_class['fee'], 2);
                            $sections[$sid]['classes'][$cid]['live_fee'] = $section_class['fee'];
                        }
                        if( $festival['virtual'] == 'yes' && $section_virtual == 'yes' && ($section_class['feeflags']&0x08) == 0x08 ) {
                            $virtual_prices[$cid] = '$' . number_format($section_class['vfee'], 2);
                            $sections[$sid]['classes'][$cid]['virtual_fee'] = $section_class['vfee'];
                        } elseif( $festival['virtual'] == 'sections' && $section_virtual == 'yes' && ($section_class['feeflags']&0x08) == 0x08 ) {
                            $virtual_prices[$cid] = '$' . number_format($section_class['vfee'], 2);
                            $sections[$sid]['classes'][$cid]['virtual_fee'] = $section_class['vfee'];
                        }
                        //
                        // Check to see if class is still available for registration
                        //
                        if( !isset($sections[$sid]['classes'][$cid]['live_fee'])
                            && !isset($sections[$sid]['classes'][$cid]['virtual_fee'])
                            && $args['display'] != 'view' 
                            ) {
                            unset($sections[$sid]['classes'][$cid]);
                        }
                    }
                    //
                    // Only virtual option set, with same pricing
                    //
                    elseif( ($festival['flags']&0x06) == 0x02 ) {
                        if( ($sections[$sid]['classes'][$cid]['flags']&0x20) == 0x20 ) {
                            $virtual_only[$cid] = 1;
                        }
                        if( ($festival['flags']&0x08) == 0x08 && $section_live == 'no' && $section_virtual == 'no' ) {
                            unset($sections[$sid]['classes'][$cid]);
                        }
                    }
                    //
                    // Section end dates and no virtual option or pricing
                    //
                    elseif( ($festival['flags']&0x08) == 0x08 ) {
                        if( $section_live == 'no' ) {
                            unset($sections[$sid]['classes'][$cid]);
                        }
                    }
                }
            }
        }
    }
    foreach($sections as $sid => $section) {
        if( count($section['classes']) == 0 ) {
            unset($sections[$sid]);
        }
    }
    if( isset($selected_sid) && isset($sections[$selected_sid]) ) {
        $selected_section = $sections[$selected_sid];
        if( isset($selected_cid) && isset($sections[$selected_sid]['classes'][$selected_cid]) ) {
            $selected_class = $sections[$selected_sid]['classes'][$selected_cid];
        }
    }

    //
    // Check for different class submitted in form
    //
    if( isset($_POST['f-section']) && is_numeric($_POST['f-section']) && $_POST['f-section'] > 0 ) {
        if( !isset($sections[$_POST['f-section']]) ) {
            return array('stat'=>'noexist', 'err'=>array('code'=>'ciniki.musicfestivals.949', 'msg'=>'Class no longer available'));
        }
        $selected_section = $sections[$_POST['f-section']];
        if( isset($_POST["f-section-{$_POST['f-section']}-class"]) ) {
            if( !isset($sections[$_POST['f-section']]['classes'][$_POST["f-section-{$_POST['f-section']}-class"]]) ) {
                return array('stat'=>'noexist', 'err'=>array('code'=>'ciniki.musicfestivals.950', 'msg'=>'Class no longer available'));
            }
            $selected_class = $sections[$_POST['f-section']]['classes'][$_POST["f-section-{$_POST['f-section']}-class"]];
// Dead code, variables not used anywhere, removed Nov 24, 2023
//            $comp_required = 1;
//            $titles_required = 1;
//            if( ($selected_class['flags']&0x10) == 0x10 ) {
//                $comp_required = 2;
//            }
//            if( ($selected_class['flags']&0x20) == 0x20 ) {
//                $comp_required = 3;
//            }
        }
    }
    elseif( isset($registration['class_id']) ) {
        foreach($sections as $sid => $section) {
            if( isset($section['classes'][$registration['class_id']]) ) {
                $selected_section = $section;
                $selected_class = $section['classes'][$registration['class_id']];
                break;
            }
        }
    }
    if( isset($_POST['f-member_id']) && is_numeric($_POST['f-member_id']) && $_POST['f-member_id'] > 0 ) {
        if( isset($members[$_POST['f-member_id']]) ) {
            $selected_member = $members[$_POST['f-member_id']];
        } 
    }
    elseif( isset($args['member']) && $args['display'] == 'recommendation-registration' ) {
        $selected_member = $args['member'];
    }
    elseif( isset($registration['member_id']) && $registration['member_id'] > 0 ) {
        if( isset($members[$registration['member_id']]) ) {
            $selected_member = $members[$registration['member_id']];
        } 
    }

    //
    // Select the first section and class if nothing selected
    //
    if( !isset($selected_section) ) {
        foreach($sections as $section) {
            if( ($section['flags']&0x04) == 0x04 ) {
                continue;
            }
            $selected_section = $section;
            foreach($section['classes'] as $class) {
                $selected_class = $class;
                break;
            }
            break;
        }
    }
    if( isset($selected_class['options']) && $selected_class['options'] != '' ) {
        $selected_class['options'] = json_decode($selected_class['options'], true);
    }

    //
    // Setup the fields for the form
    //
    $fields = array(
        'registration_id' => array(
            'id' => 'registration_id',
            'label' => '',
            'ftype' => 'hidden',
            'value' => (isset($_POST['f-registration_id']) ? $_POST['f-registration_id'] : (isset($registration['registration_id']) ? $registration['registration_id'] : 0)),
            ),
        'action' => array(
            'id' => 'action',
            'label' => '',
            'ftype' => 'hidden',
            'value' => 'update',
            ),
        );

    //
    // Add member festivals to dropdown
    //
    if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x010000) 
        && $args['display'] != 'recommendation-registration'
        ) {
        $js_members = array();
        $now = new DateTime('now', new DateTimezone('UTC'));
        foreach($members as $mid => $member) {
            $js_members[$member['id']] = array('s'=>0,'r'=>0);  // Closed
            if( isset($member['open']) && $member['open'] == 'yes' ) {
                $js_members[$member['id']]['s'] = 1;
                if( isset($member['latefee']) ) {
                    $js_members[$member['id']]['l'] = $member['latefee'];
                }
            }
            if( isset($member['flags']) && ($member['flags']&0x02) == 0x02 ) {
                $js_members[$member['id']]['r'] = 1;
            }
        }
        if( isset($registration['member_id']) && $registration['member_id'] > 0 
            && isset($js_members[$registration['member_id']]) 
            && $js_members[$registration['member_id']]['r'] == 1
            && $args['display'] != 'view' 
            && $args['display'] != 'transferout' 
            ) {
            $args['display'] = 'recommendation-registration';
        } elseif( $args['display'] != 'view' ) {
            array_unshift($members, array(
                'id' => 0,
                'name' => 'Choose the local festival you competed in and recommended you',
                'reg_start_dt' => '',
                'reg_end_dt' => '',
                ));

            $fields['member_id'] = array(
                'id' => 'member_id',
                'ftype' => 'select',
    //            'label' => 'Recommending Local Festival',
                'label' => 'Which festival invited you?',
                'description' => 'You must choose the local festival where you competed and who recommended you to provincials.<br><br><b>DO NOT CHOOSE Kitchener-Waterloo unless you competed in the Kitchener Waterloo Kiwanis Music Festival in April.</b>',
                'blank' => 'no',
                'size' => 'large',
                'required' => 'yes',
                'editable' => 'yes',
                'options' => $members, 
                'value' => (isset($_POST['f-member_id']) ? $_POST['f-member_id'] : (isset($registration['member_id']) ? $registration['member_id'] : 0)),
                'onchange' => 'memberSelected()',
                );
            $fields['member_notallowed'] = [
                'id' => 'member_notallowed',
                'ftype' => 'break',
                'class' => 'member-notallowed hidden',
//                'class' => 'member-notallowed' . ($args['display'] == 'view' ? '' : ' hidden'),
                ];
            $fields['member_notallowed_msg'] = [
                'id' => 'member_notallowed_msg',
                'ftype' => 'content',
                'size' => 'large',
                'label' => '',
                'description' => "You must register with the link provided from your local festival. Please contact them for more information.",
                ];
            $fields['member_break'] = array(
                'id' => 'member_break',
                'ftype' => 'break',
                'class' => 'member-break' . ($args['display'] == 'view' ? '' : ' hidden'),
                );
            if( $fields['member_id']['value'] > 0 
                && isset($js_members[$fields['member_id']['value']]) 
                && $js_members[$fields['member_id']['value']]['s'] == 1
                ) {
                $fields['member_break']['class'] = 'member-break';  
            }
        }
    }

    //
    // Check if the selected class is from a section that should not be allowed to change class
    //
    if( (isset($selected_section) && ($selected_section['flags']&0x04) == 0x04 && isset($selected_class))
        || $args['display'] == 'recommendation-registration'
        ) {
        $fields['section'] = array(
            'id' => 'section',
            'ftype' => 'hidden',
            'value' => $selected_section['id'],
            );
        $fields["section-{$selected_section['id']}-classes"] = array(
            'id' => "section-{$selected_section['id']}-class",
            'ftype' => 'hidden',
            'value' => $selected_class['id'],
            );
        $fields['class_name'] = array(
            'id' => 'class_name',
            'ftype' => 'content',
            'label' => 'Class',
            'description' => $selected_section['name'] . ' - ' . $selected_class['name'],
            );
        if( !isset($registration['status']) && isset($selected_class['synopsis']) && $selected_class['synopsis'] != '' ) {
            $fields['class_synopsis'] = array(
                'id' => 'class_synopsis',
                'ftype' => 'content',
                'label' => '',
                'size' => 'large',
                'description' => $selected_class['synopsis'],
                );
        }
        if( !isset($registration['status']) && ($festival['flags']&0x06) == 0x06 && ($selected_class['feeflags']&0x0a) != 0x0a ) {
            $price = '';
            if( isset($festival['live']) && $festival['live'] != 'no' 
                && isset($selected_class['feeflags']) && ($selected_class['feeflags']&0x02) == 0x02
                && isset($selected_class['live_fee']) 
                ) {
                $price = '<b>Live Only</b>: $' . number_format($selected_class['live_fee'], 2);
                if( isset($selected_member['latefee']) ) {
                    $price .= ' + $' . $selected_member['latefee'] . ' late fee';
                }
            }
            elseif( isset($festival['virtual']) && $festival['virtual'] != 'no' 
                && isset($selected_class['feeflags']) && ($selected_class['feeflags']&0x08) == 0x08
                && isset($selected_class['virtual_fee']) 
                ) {
                $price .= '<b>Virtual Only</b>: $' . number_format($selected_class['virtual_fee'], 2);
                if( isset($selected_member['latefee']) ) {
                    $price .= ' + $' . $selected_member['latefee'] . ' late fee';
                }
            }
            if( $price != '' ) {
                $fields['class_price'] = array(
                    'id' => 'class_price',
                    'ftype' => 'content',
                    'label' => '',
                    'class' => 'large',
                    'description' => $price,
                    );
            }
        }
    } else {
        //
        // Remove any hidden from registration form classes
        //
        foreach($sections as $sid => $section) {
            if( ($section['flags']&0x04) == 0x04 ) {
                unset($sections[$sid]);
            }
        }

        $fields['section'] = array(
            'id' => 'section',
            'ftype' => 'select',
            'label' => 'Section',
            'blank' => 'no',
            'size' => 'small',
            'required' => 'yes',
            'flex-basis' => '10em',
            'onchange' => 'sectionSelected()',
            'options' => $sections,
            'value' => (isset($selected_section) ? $selected_section['id'] : (isset($registration['section']) ? $registration['section'] : '')),
            );

        //
        // Add the classes for each section
        //
        foreach($sections as $sid => $section) {
            if( isset($section['classes']) ) {
                $fields["section-{$sid}-classes"] = array(
                    'id' => "section-{$sid}-class",
                    'ftype' => 'select',
                    'label' => 'Class',
                    'required' => 'yes',
                    'class' => isset($selected_section['id']) && $selected_section['id'] == $sid ? '' : 'hidden',
                    'blank' => 'no',
                    'size' => 'medium',
                    'flex-basis' => '32em',
                    'options' => $section['classes'],
                    'option-id-field' => 'id',
                    'option-value-field' => 'codename',
                    'onchange' => "classSelected({$sid})",
                    'value' => isset($selected_class['id']) ? $selected_class['id'] : '',
                    );
            }
        }

        $fields['class_synopsis'] = array(
            'id' => 'class_synopsis',
            'ftype' => 'htmlcontent',
            'class' => (isset($selected_class['synopsis']) && $selected_class['synopsis'] != '' ? '' : 'hidden'),
            'label' => '',
            'size' => 'large',
            'content' => isset($selected_class['synopsis']) ? $selected_class['synopsis'] : '',
            );
    }

    //
    // Add competitor information 
    //
    for($i = 1; $i <= 5; $i++) {
        $required = 'no';
        if( isset($selected_class) && $i <= $selected_class['max_competitors'] ) {
            $class = '';
            if( $i <= $selected_class['min_competitors'] ) {
                $required = 'yes';
            }
        } else {
            $class = 'hidden';
        }
        $prefix = '';
        if( $i == 1 && isset($selected_class) && $selected_class['max_competitors'] > 1 ) {
            $prefix = '1st ';
        } elseif( $i == 2 ) {
            $prefix = '2nd ';
        } elseif( $i == 3 ) {
            $prefix = '3rd ';
        } elseif( $i == 4 ) {
            $prefix = '4th ';
        } elseif( $i == 5 ) {
            $prefix = '5th ';
        }
        if( isset($selected_class) ) {
            $label = $prefix . (($selected_class['flags']&0x8000) == 0x8000 ? 'Group/Ensemble' : $festival['competitor-label-singular']);
        } else {
            $label = $festival['competitor-label-singular'];
        }
        $comp_id = isset($_POST["f-competitor{$i}_id"]) && ($_POST["f-competitor{$i}_id"] == '' || $_POST["f-competitor{$i}_id"] > -1) ? $_POST["f-competitor{$i}_id"] : (isset($registration["competitor{$i}_id"]) ? $registration["competitor{$i}_id"] : 0);
        $fields["competitor{$i}_id"] = array(
            'id' => "competitor{$i}_id",
            'ftype' => 'select',
            'size' => 'large',
            'class' => $class,
            'required' => $required,
            'label' => $label,
            'onchange' => "competitorSelected({$i})",
            'options' => $competitors,
            'value' => $comp_id,
            );
        $fields["competitor{$i}_id"]['options']['addindividual'] = array(
            'id' => '-1',
            'class' => (isset($selected_class['flags']) && ($selected_class['flags']&0xC000) == 0x8000 ? 'hidden' : ''),
            'name' => 'Add Individual ' . $festival['competitor-label-singular'],
            );
        if( !isset($festival['competitor-group-disable']) || $festival['competitor-group-disable'] != 'yes' ) {
            $fields["competitor{$i}_id"]['options']['addgroup'] = array(
                'id' => '-2',
                'class' => (isset($selected_class['flags']) && ($selected_class['flags']&0xC000) == 0x4000 ? 'hidden' : ''),
                'name' => 'Add Group/Ensemble',
                );
        }
            //
            // DO NOT ADD EDIT BUTTON
            // It will confuse customers and think to change competitor they just change name 
            // but will change all registrations for that competitor.
            // 
/*        $fields["competitor{$i}_edit"] = array(
            'id' => "competitor{$i}_edit",
            'label' => '',
            'ftype' => 'button',
            'size' => 'tiny',
            'class' => ($comp_id > 0 ? '' : $class),
            'value' => "Edit {$festival['competitor-label-singular']}",
            'href' => "javascript: competitorEdit({$i});",
            ); */
    }

    //
    // Add the instrument field
    //
    $fields["instrument"] = array(
        'id' => "instrument",
        'ftype' => 'text',
        'class' => (isset($selected_class) && ($selected_class['flags']&0x04) == 0x04 ? '' : 'hidden'),
        'required' => 'yes',
        'size' => 'large',
        'label' => "{$festival['competitor-label-singular']} Instrument",
        'value' => isset($_POST["f-instrument"]) ? trim($_POST["f-instrument"]) : (isset($registration["instrument"]) ? $registration["instrument"] : ''),
        );

    //
    // Add teacher
    //
    if( $customer_type != 20 
        && (!isset($festival['registration-teacher']) || in_array($festival['registration-teacher'], ['optional', 'required'])) 
        ) {
        $fields["teacher_customer_id"] = array(
            'id' => "teacher_customer_id",
            'ftype' => 'select',
            'size' => 'large',
            'label' => "Teacher",
            'blank-label' => '',
            'onchange' => "teacherSelected()",
            'options' => $teachers,
            'required' => (isset($festival['registration-teacher']) && $festival['registration-teacher'] == 'required' ? 'yes' : 'no'),
            'complex_options' => array(
                'value' => 'id',
                'name' => 'name',
                ),
            'value' => isset($_POST["f-teacher_customer_id"]) ? $_POST["f-teacher_customer_id"] : (isset($registration["teacher_customer_id"]) ? $registration["teacher_customer_id"] : 0),
            );
        $fields['teacher_first'] = array(
            'id' => 'teacher_first',
            'label' => 'Teacher First Name',
            'ftype' => 'text',
            'size' => 'medium',
            'required' => 'yes',
            'class' => isset($_POST['f-teacher_customer_id']) && $_POST['f-teacher_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-teacher_first']) ? trim($_POST['f-teacher_first']) : '',
            );
        $fields['teacher_last'] = array(
            'id' => 'teacher_last',
            'label' => 'Teacher Last Name',
            'ftype' => 'text',
            'size' => 'medium',
            'required' => 'yes',
            'class' => isset($_POST['f-teacher_customer_id']) && $_POST['f-teacher_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-teacher_last']) ? trim($_POST['f-teacher_last']) : '',
            );
        $fields['teacher_email'] = array(
            'id' => 'teacher_email',
            'label' => 'Teacher Email',
            'ftype' => 'text',
            'size' => 'medium',
            'required' => 'yes',
            'class' => isset($_POST['f-teacher_customer_id']) && $_POST['f-teacher_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-teacher_email']) ? trim($_POST['f-teacher_email']) : '',
            );
        if( isset($_POST['f-teacher_phone']) && $_POST['f-teacher_phone'] != '' ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'hooks', 'phoneFormat');
            $rc = ciniki_tenants_hooks_phoneFormat($ciniki, $tnid, ['number'=>$_POST['f-teacher_phone']]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }
            if( isset($rc['formatted_number']) ) {
                $_POST['f-teacher_phone'] = $rc['formatted_number'];
            }
        }
        $fields['teacher_phone'] = array(
            'id' => 'teacher_phone',
            'label' => 'Teacher Phone',
            'ftype' => 'text',
            'size' => 'medium',
            'class' => isset($_POST['f-teacher_customer_id']) && $_POST['f-teacher_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-teacher_phone']) ? trim($_POST['f-teacher_phone']) : '',
            );
        $fields["teacher_customer_id"]['options']['add'] = array(
            'id' => '-1',
            'name' => 'Add Teacher',
            );
/*        $fields['teacher_share'] = array(
            'id' => 'teacher_share',
            'label' => 'Share registration with Teacher',
            'ftype' => 'checkbox',
            'size' => 'medium',
            'class' => isset($_POST['f-teacher_customer_id']) && $_POST['f-teacher_customer_id'] != 0 && $_POST['f-teacher_customer_id'] != '' ? '' : (isset($registration['teacher_customer_id']) && $registration['teacher_customer_id'] != 0 ? '' : 'hidden'),
            'value' => isset($_POST["f-teacher_share"]) ? $_POST["f-teacher_share"] : (isset($registration["teacher_share"]) ? $registration["teacher_share"] : 'on'),
            );
        if( isset($_POST["f-teacher_share"]) ) {
            $fields['teacher_share']['value'] = $_POST["f-teacher_share"];
        } elseif( isset($_POST["f-teacher_customer_id"]) ) {
            $fields['teacher_share']['value'] = 'off';
        } */
    }

    //
    // Add the accompanist field
    //
    if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x8000) ) {
        $fields["accompanist_customer_id"] = array(
            'id' => "accompanist_customer_id",
            'ftype' => 'select',
            'class' => (isset($selected_class) && ($selected_class['flags']&0x403000) > 0 ? '' : 'hidden'),
            'size' => 'large',
            'required' => (isset($selected_class) && ($selected_class['flags']&0x1000) > 0 ? 'yes' : 'no'),
            'label' => "Accompanist",
            'blank-label' => '',
            'onchange' => "accompanistSelected()",
            'options' => $accompanists,
            'complex_options' => array(
                'value' => 'id',
                'name' => 'name',
                ),
            'value' => isset($_POST["f-accompanist_customer_id"]) ? $_POST["f-accompanist_customer_id"] : (isset($registration["accompanist_customer_id"]) ? $registration["accompanist_customer_id"] : 0),
            );
        $fields['accompanist_first'] = array(
            'id' => 'accompanist_first',
            'label' => 'Accompanist First Name',
            'ftype' => 'text',
            'size' => 'medium',
            'required' => 'yes',
            'class' => isset($_POST['f-accompanist_customer_id']) && $_POST['f-accompanist_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-accompanist_first']) ? trim($_POST['f-accompanist_first']) : '',
            );
        $fields['accompanist_last'] = array(
            'id' => 'accompanist_last',
            'label' => 'Accompanist Last Name',
            'ftype' => 'text',
            'size' => 'medium',
            'required' => 'yes',
            'class' => isset($_POST['f-accompanist_customer_id']) && $_POST['f-accompanist_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-accompanist_last']) ? trim($_POST['f-accompanist_last']) : '',
            );
        $fields['accompanist_email'] = array(
            'id' => 'accompanist_email',
            'label' => 'Accompanist Email',
            'ftype' => 'text',
            'size' => 'medium',
            'required' => 'yes',
            'class' => isset($_POST['f-accompanist_customer_id']) && $_POST['f-accompanist_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-accompanist_email']) ? trim($_POST['f-accompanist_email']) : '',
            );
        if( isset($_POST['f-accompanist_phone']) && $_POST['f-accompanist_phone'] != '' ) {
            ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'hooks', 'phoneFormat');
            $rc = ciniki_tenants_hooks_phoneFormat($ciniki, $tnid, ['number'=>$_POST['f-accompanist_phone']]);
            if( $rc['stat'] != 'ok' ) {
                return $rc;
            }
            if( isset($rc['formatted_number']) ) {
                $_POST['f-accompanist_phone'] = $rc['formatted_number'];
            }
        }
        $fields['accompanist_phone'] = array(
            'id' => 'accompanist_phone',
            'label' => 'Accompanist Phone',
            'ftype' => 'text',
            'size' => 'medium',
            'class' => isset($_POST['f-accompanist_customer_id']) && $_POST['f-accompanist_customer_id'] == -1 ? '' : 'hidden',
            'value' => isset($_POST['f-accompanist_phone']) ? trim($_POST['f-accompanist_phone']) : '',
            );
        $fields["accompanist_customer_id"]['options']['add'] = array(
            'id' => '-1',
            'name' => 'Add Accompanist',
            );
        if( isset($festival['edit-accompanist']) && $festival['edit-accompanist'] == 'yes' ) {
            $dt = new DateTime($festival['accompanist_end_dt'], new DateTimezone('UTC'));
            $dt->setTimezone(new DateTimezone($intl_timezone));
            $fields["accompanist_customer_id"]['options']['tbd'] = array(
                'id' => '-2',
                'name' => 'I will add an Accompanist by ' . $dt->format('M jS, Y'),
                );
            $fields["accompanist_customer_id"]['options']['add']['name'] = 'Add Accompanist Now';
        }
//        if( isset($args['display']) && $args['display'] == 'transferout' ) {
//            $fields["accompanist_customer_id"]['editable'] = 'no';
//        }
/*        $fields['accompanist_share'] = array(
            'id' => 'accompanist_share',
            'label' => 'Share registration with Accompanist',
            'ftype' => 'checkbox',
            'size' => 'medium',
            'class' => isset($_POST['f-accompanist_customer_id']) && $_POST['f-accompanist_customer_id'] != 0 && $_POST['f-accompanist_customer_id'] != '' ? '' : (isset($registration['accompanist_customer_id']) && $registration['accompanist_customer_id'] != 0 ? '' : 'hidden'),
            'value' => isset($_POST["f-accompanist_share"]) ? $_POST["f-accompanist_share"] : (isset($registration["accompanist_share"]) ? $registration["accompanist_share"] : 'on'),
            );
        if( isset($_POST["f-accompanist_share"]) ) {
            $fields['accompanist_share']['value'] = $_POST["f-accompanist_share"];
        } elseif( isset($_POST["f-accompanist_customer_id"]) ) {
            $fields['accompanist_share']['value'] = 'off';
        } */
    }

    //
    // Check if virtual performance option is available
    //
    $participation = isset($registration['participation']) ? $registration['participation'] : -1;
    if( isset($_POST['f-participation']) && $_POST['f-participation'] == 0 ) {
        $participation = 0;
    } elseif( isset($_POST['f-participation']) && $_POST['f-participation'] == 1 ) {
        $participation = 1;
    } elseif( isset($_POST['f-participation']) && $_POST['f-participation'] == 2 ) {
        $participation = 2;
    } elseif( $participation == -1 && isset($selected_class) && ($selected_class['feeflags']&0x0a) == 0x08 ) {
        $participation = 1;
    }
    
    // FIXME: May need a Adjudication Plus and Virtual flag check first
    // Virtual
    if( ($festival['flags']&0x02) == 0x02 ) {
        $fields['line-participation'] = array(
            'id' => 'line-participation',
            'ftype' => 'line',
            );
        $fields['participation'] = array(
            'id' => 'participation',
            'label' => isset($festival['registration-participation-label']) && $festival['registration-participation-label'] != '' ? $festival['registration-participation-label'] : 'I would like to participate',
            'onchange' => 'participationSelected()',
            'ftype' => 'select',
            'blank' => 'no',
            'required' => 'yes',
            'size' => 'large',
            'options' => array(
                '-1' => 'Please choose how you will participate',
                '0' => 'in person on a date to be scheduled',
                '1' => 'virtually and submit a video',
                ),
            'value' => isset($_POST['f-participation']) ? $_POST['f-participation'] : (isset($registration['participation']) ? $registration['participation'] : -1),
            );
        //
        // Setup pricing for virtual option with separate virtual pricing
        //
        if( ($festival['flags']&0x06) == 0x06 ) {
            if( isset($festival['live']) && $festival['live'] != 'no' 
                && isset($selected_class['feeflags']) && ($selected_class['feeflags']&0x02) == 0x02
                && isset($selected_class['live_fee']) 
//                && $selected_class['live_fee'] > 0 
                ) {
                $fields['participation']['options'][0] .= ': $' . number_format($selected_class['live_fee'], 2);
                if( isset($selected_member['latefee']) ) {
                    $fields['participation']['options'][0] .= ' + $' . $selected_member['latefee'] . ' late fee';
                }
            } else {
                unset($fields['participation']['options'][-1]);
                unset($fields['participation']['options'][0]);
//                $participation = 0;
            }
            if( isset($festival['virtual']) && $festival['virtual'] != 'no' 
                && isset($selected_class['feeflags']) && ($selected_class['feeflags']&0x08) == 0x08
                && isset($selected_class['virtual_fee']) 
//                && $selected_class['virtual_fee'] > 0 
                ) {
                $fields['participation']['options'][1] .= ': $' . number_format($selected_class['virtual_fee'], 2);
                if( isset($selected_member['latefee']) ) {
                    $fields['participation']['options'][1] .= ' + $' . $selected_member['latefee'] . ' late fee';
                }
            } else {
                if( isset($fields['participation']['options'][-1]) ) {
                    unset($fields['participation']['options'][-1]);
                }
                unset($fields['participation']['options'][1]);
            }
        }
        // 
        // Check if both options still available
        //
        elseif( ($festival['flags']&0x06) == 0x02 ) {
            if( $festival['live'] == 'no' && $festival['earlybird'] == 'no' ) {
                unset($fields['participation']['options'][-1]);
                unset($fields['participation']['options'][0]);
            }
            // Check if virtual only class
            if( isset($selected_class['flags']) && ($selected_class['flags']&0x20) == 0x20 ) {
                $fields['participation']['value'] = 1;
                $participation = 1;
                $fields['participation']['class'] = 'hidden';
                $fields['line-participation']['class'] = 'hidden';
            }
        }
        //
        // Check if selected class should hide participation
        //
        if( ($festival['flags']&0x06) == 0x06 
            && isset($selected_class['feeflags']) && ($selected_class['feeflags']&0x0a) != 0x0a 
            ) {
            $fields['line-participation']['class'] = 'hidden';
            $fields['participation']['class'] = 'hidden';
        }
    }
    // Adjudication Plus
    elseif( ($festival['flags']&0x10) == 0x10 ) {
        $fields['line-participation'] = array(
            'id' => 'line-participation',
            'ftype' => 'line',
            );
        $fields['participation'] = array(
            'id' => 'participation',
            'label' => 'Adjudication Level',
            'onchange' => 'participationSelected()',
            'ftype' => 'select',
            'blank' => 'no',
            'required' => 'yes',
            'size' => 'large',
            'options' => array(
                '-2' => 'Please select regular or plus for your adjudication',
                '0' => 'Regular Adjudication',
                '2' => 'Adjudication Plus',
                ),
            'value' => isset($_POST['f-participation']) ? $_POST['f-participation'] : (isset($registration['participation']) ? $registration['participation'] : -2),
            );
        //
        // Setup pricing for virtual option with separate virtual pricing
        //
        $fields['participation']['options'][0] .= ': $' . number_format($selected_class['fee'], 2);
        $fields['participation']['options'][2] .= ': $' . number_format($selected_class['plus_fee'], 2);
        if( ($selected_class['feeflags']&0x22) != 0x22 ) {
            unset($fields['participation']['options'][-2]);
            $fields['line-participation']['class'] = 'hidden';
            $fields['participation']['class'] = 'hidden';
            if( ($selected_class['feeflags']&0x02) == 0 ) {
                unset($fields['participation']['options'][0]);
            }
            if( ($selected_class['feeflags']&0x20) == 0 ) {
                unset($fields['participation']['options'][2]);
            }
        }
    }

    //
    // Add performing titles
    //
    for($i = 1; $i <= 8; $i++ ) {
        $css_class = '';
        $css_class = ($i > 0 ? 'hidden' : '');
        $required = 'yes';
        if( isset($selected_class) && $i <= $selected_class['max_titles'] ) {
            $css_class = '';
        }
        if( isset($selected_class) && $i > $selected_class['min_titles'] ) {
            $required = 'no';
        }
        elseif( !isset($selected_class) && $i > 1 ) {
            $required = 'no';
            $css_class = '';
        }
        $video_class = $css_class;
        $music_class = $css_class;
        $backtrack_class = 'hidden';
        $backtrack_option_class = 'hidden';
        $artwork_class = 'hidden';
        $document_class = 'hidden';
        if( $participation != 1 ) {
            $video_class = 'hidden';
            $music_class = 'hidden';
            $backtrack_class = 'hidden';
            if( isset($selected_class['titleflags']) && ($selected_class['titleflags']&0xC00000) > 0 ) {
                $music_class = $css_class;
            }
        }
        if( isset($selected_class['flags']) && ($selected_class['flags']&0x020000) > 0 ) {
            $video_class = 'hidden';
        }
        if( isset($selected_class['flags']) && ($selected_class['flags']&0x200000) > 0 ) {
            $music_class = 'hidden';
        }
        if( isset($selected_class['flags']) && ($selected_class['flags']&0x03000000) > 0 ) {
            $backtrack_class = $css_class;
        }
        if( isset($selected_class['flags']) && ($selected_class['flags']&0x400000) > 0 ) {
            $flagbit = pow(2, ($i+7));
            $backtrack_option_class = $css_class;
            $backtrack_class = 'hidden';
            if( isset($registration['flags']) && ($registration['flags']&$flagbit) == $flagbit ) {
                $backtrack_class = $css_class;
            }
        }

        if( isset($selected_class['titleflags']) && ($selected_class['titleflags']&0x0300) > 0 ) {
            $artwork_class = $css_class;
        }
        if( isset($selected_class['titleflags']) && ($selected_class['titleflags']&0xC0) > 0 ) {
            $document_class = $css_class;
        }
        if( isset($fields['member_break']['class']) && str_contains($fields['member_break']['class'], 'hidden') ) {
            $css_class = 'hidden';
        }

        //
        // Setup the title prefix
        //
        $prefix = '1st';
        if( $i == 2 ) {
            $prefix = '2nd';
        } elseif( $i == 3 ) {
            $prefix = '3rd';
        } elseif( $i > 3 ) {
            $prefix = $i . 'th';
        }

//        $fields["line-title-{$i}"] = array(
//            'id' => "line-title-{$i}",
//            'ftype' => 'line',
//            'class' => $css_class,
//            );
        $fields["line-title-{$i}"] = array(
            'id' => "line-title-{$i}",
            'ftype' => 'break',
            'label' => "Selection #{$i}",
            'class' => $css_class,
            );
        $title = 'Title';
        $fields["title{$i}"] = array(
            'id' => "title{$i}",
            'ftype' => 'text',
            'flex-basis' => '50%',
            'class' => $css_class,
            'required' => $required,
            'size' => 'small',
            'label' => (isset($festival['registration-title-label']) && $festival['registration-title-label'] != '' ? $festival['registration-title-label'] : "Title"),
            'value' => isset($_POST["f-title{$i}"]) ? trim($_POST["f-title{$i}"]) : (isset($registration["title{$i}"]) ? $registration["title{$i}"] : ''),
            'help' => isset($festival['registration-title-help']) ? $festival['registration-title-help'] : '',
            );
        if( isset($selected_class['title_label']) && $selected_class['title_label'] != '' ) {
            $fields["title{$i}"]['label'] = $selected_class['title_label'];
        }
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["title{$i}"]) ) {
            $fields["title{$i}"]['value'] = $selected_class['options']["title{$i}"];
            $fields["title{$i}"]['editable'] = 'no';
            $fields["title{$i}"]['disabled'] = 'yes';
        } elseif( isset($_POST["f-title{$i}"]) ) {
            $fields["title{$i}"]['value'] = trim($_POST["f-title{$i}"]);
        } elseif( isset($registration["title{$i}"]) ) {
            $fields["title{$i}"]['value'] = $registration["title{$i}"];
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["title{$i}"]['value'] = '';
        }
        if( $tlflags > 0 ) {
            $fields["title{$i}"]['onkeyup'] = "searchTitles(event,{$i});";
            $fields["title{$i}"]['onfocus'] = "searchTitles(event,{$i});";
            $fields["title{$i}"]['onblur'] = "hideTitles(event,{$i});";
            $fields["title{$i}"]['autocomplete'] = "off";
        }
        if( $i == 1 && $args['display'] == 'recommendation-registration' && $fields["title{$i}"]['value'] != '' ) {
            $fields["title{$i}"]['editable'] = 'no';
        }

        $fields["opus{$i}"] = array(
            'id' => "opus{$i}",
            'ftype' => 'text',
            'flex-basis' => '50%',
            'class' => $css_class,
            'required' => $required,
            'size' => 'small',
            'label' => (isset($festival['registration-opus-label']) && $festival['registration-opus-label'] != '' ? $festival['registration-opus-label'] : "Opus"),
            'error_label' => (isset($festival['registration-opus-label']) && $festival['registration-opus-label'] != '' ? $festival['registration-opus-label'] : "Opus"),
            'value' => isset($_POST["f-opus{$i}"]) ? trim($_POST["f-opus{$i}"]) : (isset($registration["opus{$i}"]) ? $registration["opus{$i}"] : ''),
            'help' => isset($festival['registration-opus-help']) ? $festival['registration-opus-help'] : '',
            );
        if( isset($selected_class['opus_label']) && $selected_class['opus_label'] != '' ) {
            $fields["opus{$i}"]['label'] = $selected_class['opus_label'];
        }
        if( !isset($selected_class) || ($selected_class['titleflags']&0x0C00) == 0 ) {
            $fields["opus{$i}"]['required'] = 'no';
            $fields["opus{$i}"]['class'] = 'hidden';
        }
        elseif( $required == 'yes' && ($selected_class['titleflags']&0x0800) == 0x0800) {
            $fields["opus{$i}"]['required'] = 'no';
        }
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["opus{$i}"]) ) {
            $fields["opus{$i}"]['value'] = $selected_class['options']["opus{$i}"];
            $fields["opus{$i}"]['editable'] = 'no';
            $fields["opus{$i}"]['disabled'] = 'yes';
        } elseif( isset($_POST["f-opus{$i}"]) ) {
            $fields["opus{$i}"]['value'] = trim($_POST["f-opus{$i}"]);
        } elseif( isset($registration["opus{$i}"]) ) {
            $fields["opus{$i}"]['value'] = $registration["opus{$i}"];
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["opus{$i}"]['value'] = '';
        }
        if( $i == 1 && $args['display'] == 'recommendation-registration' && $fields["opus{$i}"]['value'] != '' ) {
            $fields["opus{$i}"]['editable'] = 'no';
        }

        $fields["movements{$i}"] = array(
            'id' => "movements{$i}",
            'ftype' => 'text',
            'flex-basis' => '50%',
            'class' => $css_class,
            'required' => $required,
            'size' => 'small',
            'label' => (isset($festival['registration-movements-label']) && $festival['registration-movements-label'] != '' ? $festival['registration-movements-label'] : "Movements"),
            'error_label' => (isset($festival['registration-movements-label']) && $festival['registration-movements-label'] != '' ? $festival['registration-movements-label'] : "Movements"),
            'value' => isset($_POST["f-movements{$i}"]) ? trim($_POST["f-movements{$i}"]) : (isset($registration["movements{$i}"]) ? $registration["movements{$i}"] : ''),
            'help' => isset($festival['registration-movements-help']) ? $festival['registration-movements-help'] : '',
            );
        if( isset($selected_class['movements_label']) && $selected_class['movements_label'] != '' ) {
            $fields["movements{$i}"]['label'] = $selected_class['movements_label'];
        }
        if( !isset($selected_class) || ($selected_class['flags']&0x0C000000) == 0 ) {
            $fields["movements{$i}"]['required'] = 'no';
            $fields["movements{$i}"]['class'] = 'hidden';
        }
        elseif( $required == 'yes' && ($selected_class['flags']&0x08000000) == 0x08000000 ) {
            $fields["movements{$i}"]['required'] = 'no';
        }
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["movements{$i}"]) ) {
            $fields["movements{$i}"]['value'] = $selected_class['options']["movements{$i}"];
            $fields["movements{$i}"]['editable'] = 'no';
            $fields["movements{$i}"]['disabled'] = 'yes';
        } elseif( isset($_POST["f-movements{$i}"]) ) {
            $fields["movements{$i}"]['value'] = trim($_POST["f-movements{$i}"]);
        } elseif( isset($registration["movements{$i}"]) ) {
            $fields["movements{$i}"]['value'] = $registration["movements{$i}"];
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["movements{$i}"]['value'] = '';
        }
        if( $i == 1 && $args['display'] == 'recommendation-registration' && $fields["movements{$i}"]['value'] != '' ) {
            $fields["movements{$i}"]['editable'] = 'no';
        }

        $fields["musical{$i}"] = array(
            'id' => "musical{$i}",
            'ftype' => 'text',
            'flex-basis' => '50%',
            'class' => $css_class,
            'required' => $required,
            'size' => 'small',
            'label' => (isset($festival['registration-musical-label']) && $festival['registration-musical-label'] != '' ? $festival['registration-musical-label'] : "Musical"),
            'error_label' => (isset($festival['registration-musical-label']) && $festival['registration-musical-label'] != '' ? $festival['registration-musical-label'] : "Musical"),
            'value' => isset($_POST["f-musical{$i}"]) ? trim($_POST["f-musical{$i}"]) : (isset($registration["musical{$i}"]) ? $registration["musical{$i}"] : ''),
            'help' => isset($festival['registration-musical-help']) ? $festival['registration-musical-help'] : '',
            );
        if( isset($selected_class['musical_label']) && $selected_class['musical_label'] != '' ) {
            $fields["musical{$i}"]['label'] = $selected_class['musical_label'];
        }
        if( !isset($selected_class) || ($selected_class['titleflags']&0xC000) == 0 ) {
            $fields["musical{$i}"]['required'] = 'no';
            $fields["musical{$i}"]['class'] = 'hidden';
        }
        elseif( $required == 'yes' && ($selected_class['titleflags']&0x8000) == 0x8000 ) {
            $fields["musical{$i}"]['required'] = 'no';
        }
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["musical{$i}"]) ) {
            $fields["musical{$i}"]['value'] = $selected_class['options']["musical{$i}"];
            $fields["musical{$i}"]['editable'] = 'no';
            $fields["musical{$i}"]['disabled'] = 'yes';
        } elseif( isset($_POST["f-musical{$i}"]) ) {
            $fields["musical{$i}"]['value'] = trim($_POST["f-musical{$i}"]);
        } elseif( isset($registration["musical{$i}"]) ) {
            $fields["musical{$i}"]['value'] = $registration["musical{$i}"];
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["musical{$i}"]['value'] = '';
        }
        if( $i == 1 && $args['display'] == 'recommendation-registration' && $fields["musical{$i}"]['value'] != '' ) {
            $fields["musical{$i}"]['editable'] = 'no';
        }

        $fields["composer{$i}"] = array(
            'id' => "composer{$i}",
            'ftype' => 'text',
            'flex-basis' => '50%',
            'class' => $css_class,
            'required' => $required,
            'size' => 'small',
            'label' => (isset($festival['registration-composer-label']) && $festival['registration-composer-label'] != '' ? $festival['registration-composer-label'] : "Composer"),
            'error_label' => (isset($festival['registration-composer-label']) && $festival['registration-composer-label'] != '' ? $festival['registration-composer-label'] : "Composer"),
            'value' => isset($_POST["f-composer{$i}"]) ? trim($_POST["f-composer{$i}"]) : (isset($registration["composer{$i}"]) ? $registration["composer{$i}"] : ''),
            'help' => isset($festival['registration-composer-help']) ? $festival['registration-composer-help'] : '',
            );
        if( isset($selected_class['composer_label']) && $selected_class['composer_label'] != '' ) {
            $fields["composer{$i}"]['label'] = $selected_class['composer_label'];
        }
        if( !isset($selected_class) || ($selected_class['flags']&0x30000000) == 0 ) {
            $fields["composer{$i}"]['required'] = 'no';
            $fields["composer{$i}"]['class'] = 'hidden';
        }
        elseif( ($selected_class['flags']&0x20000000) == 0x20000000 ) {
            $fields["composer{$i}"]['required'] = 'no';
        }
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["composer{$i}"]) ) {
            $fields["composer{$i}"]['value'] = $selected_class['options']["composer{$i}"];
            $fields["composer{$i}"]['editable'] = 'no';
            $fields["composer{$i}"]['disabled'] = 'yes';
        } elseif( isset($_POST["f-composer{$i}"]) ) {
            $fields["composer{$i}"]['value'] = trim($_POST["f-composer{$i}"]);
        } elseif( isset($registration["composer{$i}"]) ) {
            $fields["composer{$i}"]['value'] = $registration["composer{$i}"];
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["composer{$i}"]['value'] = '';
        }
        if( $i == 1 && $args['display'] == 'recommendation-registration' && $fields["composer{$i}"]['value'] != '' ) {
            $fields["composer{$i}"]['editable'] = 'no';
        }

        $fields["arranger{$i}"] = array(
            'id' => "arranger{$i}",
            'ftype' => 'text',
            'flex-basis' => '50%',
            'class' => $css_class,
            'required' => $required,
            'size' => 'small',
            'label' => (isset($festival['registration-arranger-label']) && $festival['registration-arranger-label'] != '' ? $festival['registration-arranger-label'] : "Arranger"),
            'error_label' => (isset($festival['registration-arranger-label']) && $festival['registration-arranger-label'] != '' ? $festival['registration-arranger-label'] : "Arranger"),
            'value' => isset($_POST["f-arranger{$i}"]) ? trim($_POST["f-arranger{$i}"]) : (isset($registration["arranger{$i}"]) ? $registration["arranger{$i}"] : ''),
            'help' => isset($festival['registration-arranger-help']) ? $festival['registration-arranger-help'] : '',
            );
        if( isset($selected_class['arranger_label']) && $selected_class['arranger_label'] != '' ) {
            $fields["arranger{$i}"]['label'] = $selected_class['arranger_label'];
        }
        if( !isset($selected_class) || ($selected_class['titleflags']&0x0C0000) == 0 ) {
            $fields["arranger{$i}"]['required'] = 'no';
            $fields["arranger{$i}"]['class'] = 'hidden';
        }
        elseif( ($selected_class['titleflags']&0x080000) == 0x080000 ) {
            $fields["arranger{$i}"]['required'] = 'no';
        }
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["arranger{$i}"]) ) {
            $fields["arranger{$i}"]['value'] = $selected_class['options']["arranger{$i}"];
            $fields["arranger{$i}"]['editable'] = 'no';
            $fields["arranger{$i}"]['disabled'] = 'yes';
        } elseif( isset($_POST["f-arranger{$i}"]) ) {
            $fields["arranger{$i}"]['value'] = trim($_POST["f-arranger{$i}"]);
        } elseif( isset($registration["arranger{$i}"]) ) {
            $fields["arranger{$i}"]['value'] = $registration["arranger{$i}"];
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["arranger{$i}"]['value'] = '';
        }
        if( $i == 1 && $args['display'] == 'recommendation-registration' && $fields["arranger{$i}"]['value'] != '' ) {
            $fields["arranger{$i}"]['editable'] = 'no';
        }

        $fields["source{$i}"] = array(
            'id' => "source{$i}",
            'ftype' => 'text',
            'flex-basis' => '50%',
            'class' => $css_class,
            'required' => $required,
            'size' => 'small',
            'label' => (isset($festival['registration-source-label']) && $festival['registration-source-label'] != '' ? $festival['registration-source-label'] : "Source"),
            'error_label' => (isset($festival['registration-source-label']) && $festival['registration-source-label'] != '' ? $festival['registration-source-label'] : "Source"),
            'value' => isset($_POST["f-source{$i}"]) ? trim($_POST["f-source{$i}"]) : (isset($registration["source{$i}"]) ? $registration["source{$i}"] : ''),
            );
        if( isset($selected_class['source_label']) && $selected_class['source_label'] != '' ) {
            $fields["source{$i}"]['label'] = $selected_class['source_label'];
        }
        if( !isset($selected_class) || ($selected_class['titleflags']&0x03) == 0 ) {
            $fields["source{$i}"]['required'] = 'no';
            $fields["source{$i}"]['class'] = 'hidden';
        }
        elseif( ($selected_class['titleflags']&0x02) == 0x02 ) {
            $fields["source{$i}"]['required'] = 'no';
        }
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["source{$i}"]) ) {
            $fields["source{$i}"]['value'] = $selected_class['options']["source{$i}"];
            $fields["source{$i}"]['editable'] = 'no';
            $fields["source{$i}"]['disabled'] = 'yes';
        } elseif( isset($_POST["f-source{$i}"]) ) {
            $fields["source{$i}"]['value'] = trim($_POST["f-source{$i}"]);
        } elseif( isset($registration["source{$i}"]) ) {
            $fields["source{$i}"]['value'] = $registration["source{$i}"];
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["source{$i}"]['value'] = '';
        }
        if( $i == 1 && $args['display'] == 'recommendation-registration' && $fields["source{$i}"]['value'] != '' ) {
            $fields["source{$i}"]['editable'] = 'no';
        }

        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 
            && isset($selected_class['options']["perf_time{$i}"]) 
            && $selected_class['options']["perf_time{$i}"] > 0
            ) {
            $perf_time = $selected_class['options']["perf_time{$i}"];
        } elseif( isset($_POST["f-perf_time{$i}-min"]) || isset($_POST["f-perf_time{$i}-sec"]) ) {
            if( isset($_POST["f-perf_time{$i}-min"]) ) {
                $perf_time = $_POST["f-perf_time{$i}-min"]*60;
            }
            if( isset($_POST["f-perf_time{$i}-sec"]) ) {
                $perf_time += $_POST["f-perf_time{$i}-sec"];
            }
        } elseif( isset($registration["perf_time{$i}"]) ) {
            $perf_time = $registration["perf_time{$i}"];
        } else {
            $perf_time = 0;
        }
        if( $perf_time == '' ) {
            $perf_time = 0;
        }
        $fields["perf_time{$i}"] = array(
            'id' => "perf_time{$i}",
            'required' => $required,
            'class' => $css_class,
            'seconds' => (isset($festival['registration-length-format']) && $festival['registration-length-format'] == 'minonly' ? 'no' : 'yes'),
            'ftype' => 'minsec',
            'second-interval' => 5,
            'max-minutes' => 45,
            'flex-basis' => (isset($festival['registration-length-format']) && $festival['registration-length-format'] == 'minonly' ? '5rem' : '17rem'),
            'size' => (isset($festival['registration-length-format']) && $festival['registration-length-format'] == 'minonly' ? 'tiny' : 'small'),
            'label' => (isset($festival['registration-length-label']) && $festival['registration-length-label'] != '' ? $festival['registration-length-label'] : 'Piece Length'),
            'error_label' => (isset($festival['registration-length-label']) && $festival['registration-length-label'] != '' ? $festival['registration-length-label'] : 'Piece Length'),
            'value' => $perf_time,
            'help' => isset($festival['registration-perftime-help']) ? $festival['registration-perftime-help'] : '',
            );
        // Fixed titles have now time field
        if( isset($selected_class) && ($selected_class['flags']&0x10) == 0x10 && isset($selected_class['options']["perf_time{$i}"]) && $perf_time > 0 ) {
            $fields["perf_time{$i}"]['disabled'] = 'yes';
        }
        // Artwork & Documents has no time field
        if( isset($selected_class) && ($selected_class['titleflags']&0x03C0) > 0 ) {
            $fields["perf_time{$i}"]['class'] = 'hidden';
            $fields["perf_time{$i}"]['required'] = 'no';
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["perf_time{$i}"]['value'] = 0;
        }

        $fields["video_url{$i}"] = array(
            'id' => "video_url{$i}",
            'ftype' => 'text',
//            'flex-basis' => '19em',
            'required' => 'no',
            'class' => $video_class,
            'required' => 'no',
            'size' => 'medium',
            'label' => 'YouTube Video URL',
            'error_label' => 'YouTube Video URL',
            'value' => isset($_POST["f-video_url{$i}"]) ? trim($_POST["f-video_url{$i}"]) : (isset($registration["video_url{$i}"]) ? $registration["video_url{$i}"] : ''),
            'help' => isset($festival['registration-videourl-help']) ? $festival['registration-videourl-help'] : '',
            );
        if( $participation == 1 && isset($selected_class['flags']) && ($selected_class['flags']&0x010000) > 0 
            && $selected_class['min_titles'] >= $i
            ) {
            $fields["video_url{$i}"]['required'] = 'yes';
        }
        if( isset($selected_class) && $i > $selected_class['max_titles'] ) {
            $fields["video_url{$i}"]['value'] = '';
        }
        $fields["music_orgfilename{$i}"] = array(
            'id' => "music_orgfilename{$i}",
//            'flex-basis' => '19em',
            'required' => 'no',
            'class' => $music_class,
            'ftype' => 'file',
            'size' => 'medium',
            'storage_suffix' => "music{$i}",
            'accept' => 'application/pdf',
            'label' => 'Music (PDF)',
            'error_label' => 'Title Music (PDF)',
            'value' => (isset($registration["music_orgfilename{$i}"]) ? $registration["music_orgfilename{$i}"] : ''),
            'help' => isset($festival['registration-orgfilename-help']) ? $festival['registration-orgfilename-help'] : '',
            );
        if( $participation == 1 && isset($selected_class['flags']) && ($selected_class['flags']&0x100000) > 0 
            && $selected_class['min_titles'] >= $i 
            ) {
            $fields["music_orgfilename{$i}"]['required'] = 'yes';
        }
        elseif( $participation < 1 
            && isset($selected_class['titleflags']) && ($selected_class['titleflags']&0xC00000) == 0x400000 
            && $selected_class['min_titles'] >= $i 
            ) {
            $fields["music_orgfilename{$i}"]['required'] = 'yes';
        } 
        $fields["backtrack_newline{$i}"] = array(
            'id' => "backtrack_newline{$i}",
            'ftype' => 'newline',
            );
        $fields["backtrack_option{$i}"] = array(
            'id' => "backtrack_option{$i}",
            'required' => 'no',
            'class' => $backtrack_option_class,
            'ftype' => 'checkbox',
            'size' => 'tiny',
            'label' => 'Use Backtrack',
            'onchange' => 'sectionSelected()',
            'error_label' => "Backtrack Option",
            'value' => '', 
            );
        if( isset($selected_class['flags']) && ($selected_class['flags']&0x400000) == 0x400000 ) {
            if( isset($_POST['f-action']) && $_POST['f-action'] == 'update' ) {
                if( isset($_POST["f-backtrack_option{$i}"]) && $_POST["f-backtrack_option{$i}"] == 'on' ) {
                    $fields["backtrack_option{$i}"]['value'] = 'on';
                    $backtrack_class = '';
                }
            } elseif( (isset($registration['flags']) && ($registration['flags']&pow(2, ($i+7))) > 0)
                || (isset($registration["backtrack{$i}"]) && $registration["backtrack{$i}"] != '')
                ) { 
                $fields["backtrack_option{$i}"]['value'] = 'on';
                $backtrack_class = '';
            }
        }
        if( $args['display'] == 'view' ) {
            $fields["backtrack_option{$i}"]['onchange'] = "backtrackShow({$i});";
            $fields["backtrack_option{$i}"]['class'] = 'hidden';
        }
        $fields["backtrack{$i}"] = array(
            'id' => "backtrack{$i}",
//            'flex-basis' => '19em',
            'required' => 'no',
//            'required' => isset($selected_class['flags']) && ($selected_class['flags']&0x01000000) > 0 ? 'yes' : 'no',
            'class' => $backtrack_class,
            'ftype' => 'file',
            'size' => 'medium-large',
            'storage_suffix' => "backtrack{$i}",
            'accept' => 'audio/mpeg',
            'label' => "Backtrack (MP3)",
            'error_label' => "Backtrack (MP3)",
            'value' => (isset($registration["backtrack{$i}"]) ? $registration["backtrack{$i}"] : ''),
            'help' => isset($festival['registration-backtrack-help']) ? $festival['registration-backtrack-help'] : '',
            );
        if( isset($selected_class['flags']) && ($selected_class['flags']&0x01000000) > 0 
            && $selected_class['min_titles'] >= $i 
            ) {
            $fields["backtrack{$i}"]['required'] = 'yes';
        }
        $fields["artwork{$i}"] = array(
            'id' => "artwork{$i}",
            'required' => 'no',
            'class' => $artwork_class,
            'ftype' => 'file',
            'size' => 'large',
            'storage_suffix' => "artwork{$i}",
//            'accept' => 'image/jpeg',
            'label' => (isset($festival['registration-artwork-label']) && $festival['registration-artwork-label'] != '' ? $festival['registration-artwork-label'] : "Artwork (PNG/JPG/PDF)"),
            'error_label' => (isset($festival['registration-artwork-label']) && $festival['registration-artwork-label'] != '' ? $festival['registration-artwork-label'] : "Artwork (PNG/JPG/PDF)"),
            'value' => (isset($registration["artwork{$i}"]) ? $registration["artwork{$i}"] : ''),
            'help' => isset($festival['registration-artwork-help']) ? $festival['registration-artwork-help'] : '',
            );
        if( isset($selected_class['artwork_label']) && $selected_class['artwork_label'] != '' ) {
            $fields["artwork{$i}"]['label'] = $selected_class['artwork_label'];
        }
        if( isset($selected_class['titleflags']) && ($selected_class['titleflags']&0x0100) > 0 
            && $selected_class['min_titles'] >= $i 
            ) {
            $fields["artwork{$i}"]['required'] = 'yes';
        } 
        $fields["word_line_count{$i}"] = array(
            'id' => "word_line_count{$i}",
            'required' => 'no',
            'class' => $document_class,
            'ftype' => 'text',
            'size' => 'small',
            'label' => (isset($festival['registration-wordlinecount-label']) && $festival['registration-wordlinecount-label'] != '' ? $festival['registration-wordlinecount-label'] : "Word/Line Count"),
            'error_label' => (isset($festival['registration-wordlinecount-label']) && $festival['registration-wordlinecount-label'] != '' ? $festival['registration-wordlinecount-label'] : "Word/Line Count"),
            'value' => isset($_POST["f-word_line_count{$i}"]) ? trim($_POST["f-word_line_count{$i}"]) : (isset($registration["word_line_count{$i}"]) ? $registration["word_line_count{$i}"] : ''),
            'help' => isset($festival['registration-word_line_count-help']) ? $festival['registration-word_line_count-help'] : '',
            );
        if( isset($selected_class['word_line_count_label']) && $selected_class['word_line_count_label'] != '' ) {
            $fields["word_line_count{$i}"]['label'] = $selected_class['word_line_count_label'];
        }
        if( isset($selected_class['titleflags']) && ($selected_class['titleflags']&0x40) > 0 
            && $selected_class['min_titles'] >= $i 
            ) {
            $fields["word_line_count{$i}"]['required'] = 'yes';
        } 
        $fields["document{$i}"] = array(
            'id' => "document{$i}",
            'required' => 'no',
            'class' => $document_class,
            'ftype' => 'file',
            'size' => 'medium',
            'storage_suffix' => "document{$i}",
//            'accept' => 'image/jpeg',
            'label' => (isset($festival['registration-document-label']) && $festival['registration-document-label'] != '' ? $festival['registration-document-label'] : "Document (PDF)"),
            'error_label' => (isset($festival['registration-document-label']) && $festival['registration-document-label'] != '' ? $festival['registration-document-label'] : "Document (PDF)"),
            'value' => (isset($registration["document{$i}"]) ? $registration["document{$i}"] : ''),
            'help' => isset($festival['registration-document-help']) ? $festival['registration-document-help'] : '',
            );
        if( isset($selected_class['document_label']) && $selected_class['document_label'] != '' ) {
            $fields["document{$i}"]['label'] = $selected_class['document_label'];
        }
        if( isset($selected_class['titleflags']) && ($selected_class['titleflags']&0x40) > 0 
            && $selected_class['min_titles'] >= $i 
            ) {
            $fields["document{$i}"]['required'] = 'yes';
        } 
    }

    //
    // Display the scheduling requests options
    //
    if( isset($festival['registration-scheduling-requests']) && $festival['registration-scheduling-requests'] == 'yes' ) {
//        $fields['sr_line'] = [
//            'id' => 'sr_line',
//            'ftype' => 'line',
//            'class' => 'hidden',
//            ];
        $fields['sr_line'] = [
            'id' => 'sr_line',
            'ftype' => 'break',
//            'label' => 'Scheduling Requests',
            'label' => isset($selected_section['scheduling_request_title']) ? $selected_section['scheduling_request_title'] : 'Scheduling Requests',
            'class' => 'hidden',
            ];
    
        //
        // Add intro field
        //
        $fields['sr_intro'] = [
            'id' => 'sr_intro',
            'ftype' => 'htmlcontent',
//            'label' => isset($selected_section['scheduling_request_title']) ? $selected_section['scheduling_request_title'] : '',
            'size' => 'large',
            'class' => 'hidden',
            'content' => isset($selected_section['scheduling_request_intro']) ? $selected_section['scheduling_request_intro'] : '',
            ];

        //
        // Add checkboxes fields
        //
        for($i = 0; $i < $max_sr_times; $i++) {
            $fields["sr_time_{$i}"] = [
                'id' => "sr_time_{$i}",
                'label' => isset($js_sections[$selected_section['id']]['srt'][$i]) ? $js_sections[$selected_section['id']]['srt'][$i] : '',
                'ftype' => 'checkbox',
                'size' => 'large',
                'class' => 'hidden',
                'value' => '',
//                'value' => (isset($_POST['f-sr_preferred']) ? trim($_POST['f-sr_preferred']) : (isset($registration['sr_preferred']) ? $registration['sr_preferred'] :'')),
                ];
        }

        //
        // Hidden preferred field, used to store list of 
        //
        $fields['sr_preferred'] = array(
            'id' => 'sr_preferred',
            'label' => 'Preferred Dates & Times',
            'ftype' => 'textarea',
            'size' => 'tiny',
            'class' => 'hidden',
            'value' => (isset($_POST['f-sr_preferred']) ? trim($_POST['f-sr_preferred']) : (isset($registration['sr_preferred']) ? $registration['sr_preferred'] :'')),
            );

        //
        // Add conflicts field
        //
        $fields['sr_conflicts'] = array(
            'id' => 'sr_conflicts',
            'label' => 'Non-negotiable Conflicts',
            'ftype' => 'textarea',
            'size' => 'tiny',
            'class' => 'hidden',
            'value' => (isset($_POST['f-sr_conflicts']) ? trim($_POST['f-sr_conflicts']) : (isset($registration['sr_conflicts']) ? $registration['sr_conflicts'] :'')),
            );

        //
        // Turn on fields for section
        //
        if( isset($selected_section['scheduling_request_title']) && $selected_section['scheduling_request_title'] != '' 
            && ($selected_section['flags']&0x0200) == 0x0200
            ) {
            $fields['sr_line']['class'] = '';
            $fields['sr_intro']['class'] = '';
            for($i = 0; $i < $max_sr_times; $i++) {
                if( isset($js_sections[$selected_section['id']]['srt'][$i]) && $js_sections[$selected_section['id']]['srt'][$i] != '' ) {
                    $fields["sr_time_{$i}"]['class'] = '';
                    if( isset($_POST['f-action']) && $_POST['f-action'] == 'update' ) {
                        if( isset($_POST["f-sr_time_{$i}"]) && $_POST["f-sr_time_{$i}"] == 'on' ) {
                            $fields["sr_time_{$i}"]['value'] = 'on';
                        } else {
                            $fields["sr_time_{$i}"]['value'] = '';
                        }
                    } elseif( isset($registration['sr_preferred']) && str_contains($registration['sr_preferred'], $js_sections[$selected_section['id']]['srt'][$i]) ) {
                        $fields["sr_time_{$i}"]['value'] = 'on';
                    }
                }
            }
            if( !isset($js_sections[$selected_section['id']]['srt']) || count($js_sections[$selected_section['id']]['srt']) == 0 ) {
                $fields['sr_preferred']['class'] = '';
            }
            if( ($selected_section['flags']&0x0400) == 0x0400 ) {
                $fields['sr_conflicts']['class'] = '';
            }
        }
    }

    //
    // Questions
    //
    if( $questions > 0 ) {
        $fields['questions_line'] = [
            'id' => 'questions_line',
//            'ftype' => 'line',
            'ftype' => 'break',
            'class' => (isset($selected_class['questionflags']) && ($selected_class['questionflags']&0x07) > 0 ? 'break-no-title' : 'hidden'),
            ];
        if( ($questions&0x01) == 0x01 ) {
            $fields['questionflags1'] = [
                'id' => 'questionflags1',
                'ftype' => 'select',
                'class' => ($selected_class['questionflags']&0x01) == 0x01 ? '' : 'hidden',
                'label' => 'Do you want to be considered for Provincials?',
                'value' => '0',
                'blank' => 'no',
                'options' => [
                    ['id'=>0, 'name'=>'Yes, I want this registration to be considered for Provincials'],
                    ['id'=>1, 'name'=>'No, do not consider this registration for Provincials'],
                    ],
                ];
        }
        if( ($questions&0x02) == 0x02 ) {
            $fields['questionflags2'] = [
                'id' => 'questionflags2',
                'ftype' => 'select',
                'class' => ($selected_class['questionflags']&0x02) == 0x02 ? '' : 'hidden',
                'label' => 'Do you want to be considered for Music Fest?',
                'value' => '0',
                'blank' => 'no',
                'options' => [
                    ['id'=>0, 'name'=>'Yes, I want this registration to be considered for Music Fest'],
                    ['id'=>1, 'name'=>'No, do not consider this registration for Music Fest'],
                    ],
                ];
        }
        if( ($questions&0x04) == 0x04 ) {
            $fields['questionflags3'] = [
                'id' => 'questionflags3',
                'ftype' => 'select',
                'class' => ($selected_class['questionflags']&0x04) == 0x04 ? '' : 'hidden',
                'label' => 'Do you want to be considered for Can West?',
                'value' => '0',
                'blank' => 'no',
                'options' => [
                    ['id'=>0, 'name'=>'Yes, I want this registration to be considered for Can West'],
                    ['id'=>1, 'name'=>'No, do not consider this registration for Can West'],
                    ],
                ];
        }
        for($i = 1; $i <= 3; $i++) {
            if( isset($_POST["f-questionflags{$i}"]) ) {
                $fields["questionflags{$i}"]['value'] = $_POST["f-questionflags{$i}"];
            } elseif( isset($registration['flags']) && ($registration['flags']&pow(2,$i+15)) > 0 ) {
                $fields["questionflags{$i}"]['value'] = '1';
            }
        }
    }


    if( !isset($festival['registration-notes-enable']) || $festival['registration-notes-enable'] == 'yes' ) {
        $fields['line-notes'] = array(
            'id' => 'line-notes',
            'ftype' => 'break',
            'label' => 'Registration Notes',
            'class' => '',
            );
        // Check if a provincial form, hide registration by default
        if( isset($fields['member_break']['class']) && str_contains($fields['member_break']['class'], 'hidden') ) {
            $fields['line-notes']['class'] = 'hidden';
        }

        //
        // Add notes field
        //
        $fields['notes'] = array(
            'id' => 'notes',
            'label' => 'Registration Notes',
            'ftype' => 'textarea',
            'size' => 'tiny',
            'class' => 'hidden-label',
            'description' => isset($festival['registration-notes-description']) ? $festival['registration-notes-description'] : '',
            'value' => (isset($_POST['f-notes']) ? trim($_POST['f-notes']) : (isset($registration['notes']) ? $registration['notes'] :'')),
            );
    }

    if( $args['display'] == 'transferout' && isset($registration['status']) && $registration['status'] == 5 ) {
        $fields['line-transferout'] = array(
            'id' => 'line-transferout',
            'ftype' => 'break',
            'label' => 'Parent Information',
            'class' => '',
            );
        $parent_first = '';
        $parent_last = '';
        $parent_email = '';
        if( isset($competitors[$registration['competitor1_id']]['parent']) && preg_match("/^([^ ]*)\s(.*)$/", $competitors[$registration['competitor1_id']]['parent'], $m) ) {
            $parent_first = $m[1];
            $parent_last = $m[2];
        }
        if( isset($competitors[$registration['competitor1_id']]['email']) ) {
            $parent_email = $competitors[$registration['competitor1_id']]['email'];
        }
        $fields['parent_first'] = array(
            'id' => 'parent_first',
            'label' => 'First Name',
            'ftype' => 'text',
            'size' => 'medium',
            'class' => '',
            'value' => isset($_POST['f-parent_first']) ? $_POST['f-parent_first'] : $parent_first,
            );
        $fields['parent_last'] = array(
            'id' => 'parent_last',
            'label' => 'Last Name',
            'ftype' => 'text',
            'size' => 'medium',
            'class' => '',
            'value' => isset($_POST['f-parent_last']) ? $_POST['f-parent_last'] : $parent_last,
            );
        $fields['parent_email'] = array(
            'id' => 'parent_email',
            'label' => 'Parent Email',
            'ftype' => 'text',
            'size' => 'large',
            'class' => '',
            'value' => isset($_POST['f-parent_email']) ? $_POST['f-parent_email'] : $parent_email,
            );
    }

    //
    // Setup the Javascript for updating the form as fields change
    //
    $js_prices = '';
    $js_set_prices = '';
    if( ($festival['flags']&0x10) == 0x10 ) {
        $js_prices .= "var vo=[];"
            . "var clslp=" . json_encode($live_prices) . ";" // live prices
            . "var clspp=" . json_encode($plus_prices) . ";" // plus prices
            . "";
        $js_set_prices .= ""
            . "var s=C.gE('f-participation');"
            . "var v=s.value;"
            . "s.options.length=0;"
            . "s.appendChild(new Option('Please select regular or plus for your adjudication',-1));"
            . "if(clslp[c]!=null){"
                . "s.appendChild(new Option('Regular Adjudication - '+clslp[c], 0,0,(v==0?1:0)));"
            . "}"
            . "if(clspp[c]!=null){"
                . "s.appendChild(new Option('Adjudication Plus - '+clspp[c], 2,0,(v==2?1:0)));"
            . "}"
            . "";
    }
    elseif( ($festival['flags']&0x06) == 0x06 ) {
        $js_prices .= "var vo=[];"
            . "var clslp=" . json_encode($live_prices) . ";" // live prices
            . "var clsvp=" . json_encode($virtual_prices) . ";" // virtual prices
            . "";
        $js_set_prices .= 'var latefee="";';
        if( isset($js_members) ) {
            $js_set_prices .= "var mid=C.gE('f-member_id').value;"
                . "if(members[mid]!=null&&members[mid]['l']!=null){"
                    . "latefee=' + $'+members[mid].l+' late fee';"
                . "}";
        }
        $js_set_prices .= ""
            . "var s=C.gE('f-participation');"
            . "var v=s.value;"
            . "s.options.length=0;"
            . "s.appendChild(new Option('Please choose how you will participate',-1));"
            . "if(clslp[c]!=null){"
                . "if(clsvp[c]==null){"
                    . "v=0;"
                . "}"
                . "s.appendChild(new Option('in person on a date to be scheduled - '+clslp[c]+latefee, 0,0,(v==0?1:0)));"
            . "}"
            . "if(clsvp[c]!=null){"
                . "if(clslp[c]==null){"
                    . "v=1;"
                . "}"
                . "s.appendChild(new Option('virtually and submit a video - '+clsvp[c]+latefee, 1,0,(v==1?1:0)));"
            . "}"
            . "var sl=C.gE('f-line-participation');"
            . "if(classes[c]!=null&&(classes[c].ff&0x0a)!=0x0a){"
                . "s.parentNode.classList.add('hidden');"
                . "sl.classList.add('hidden');"
            . "}else{"
                . "s.parentNode.classList.remove('hidden');"
                . "sl.classList.remove('hidden');"
            . "}"
            . "video=v;"
            . "music=v;"
            . "";
    } elseif( ($festival['flags']&0x06) == 0x02 ) {
        $js_prices .=  "var vo=" . json_encode($virtual_only) . ";"; // Virtual only classes
        $js_set_prices .= ""
            . "var s=C.gE('f-participation');"
            . "var v=s.value;"
            . "var sl=C.gE('f-line-participation');"
            . "if(vo[c]!=null){"
                . "s.parentNode.classList.add('hidden');"
                . "sl.classList.add('hidden');"
                . "s.value=1;"
            . "}else{"
                . "s.parentNode.classList.remove('hidden');"
                . "sl.classList.remove('hidden');"
            . "}"
            . ""; 
    } else {
        $js_prices .= "var vo=[];";
        // Single pricing
        // FIXME: Add display for fee
    }


    $js = ""
        . "var sids=[" . implode(',', array_keys($sections)) . "];"
        . "var classes=" . json_encode($js_classes) . ";"
        . "var sections=" . json_encode($js_sections) . ";";
        if( isset($js_members) ) {
            $js .= "var members=" . json_encode($js_members) . ";";
        }
    $js .= "var video=0;"
        . "var music=0;"
        . "var lS=0;" // Live search increment counter
        . "var lSD=null;" // Live search last data results
        . "var cur_cid=" . (isset($selected_class['id']) ? $selected_class['id'] : 0) . ";" // Current class id
        . $js_prices
        . "function sectionSelected(){"
            . "var s=C.gE('f-section').value;"
            . "for(var i in sids){"
                . "var e=C.gE('f-section-'+sids[i]+'-class');"
                . "if(s==sids[i]){"
                    . "C.rC(e.parentNode,'hidden');"
                    . "classSelected(sids[i]);"
                . "}else{"
                    . "C.aC(e.parentNode,'hidden');"
                . "}"
            . "}";
    //
    // Check if scheduling requests is enabled for this festival
    //
    if( isset($festival['registration-scheduling-requests']) && $festival['registration-scheduling-requests'] == 'yes' ) {
        $js .= ""
            . "C.aC(C.gE('sr_line'),'hidden');"
            . "C.aC(C.gE('f-sr_intro').parentNode,'hidden');"
            . "for(var i=0;i<{$max_sr_times};i++){"
                . "C.aC(C.gE('f-sr_time_'+i).parentNode,'hidden');"
            . "}"
            . "C.aC(C.gE('f-sr_preferred').parentNode,'hidden');"
            . "C.aC(C.gE('f-sr_conflicts').parentNode,'hidden');"
            . "if(sections[s]!=null&&sections[s].f!=null&&(sections[s].f&0x0200)==0x0200){"
                . "C.rC(C.gE('sr_line'),'hidden');"
                . "if(sections[s].srh!=null){"
                    . "let intro=C.gE('f-sr_intro');"
                    . "C.rC(intro.parentNode,'hidden');"
                    . "intro.innerHTML=(sections[s].sri!=null?sections[s].sri:'');"
                    . "intro.parentNode.children[0].innerHTML=sections[s].sri;"
                . "}"
                . "if(sections[s].srt!=null){"
                    . "for(var i=0;i<{$max_sr_times};i++){"
                        . "if(sections[s].srt[i]!=null){"
                            . "C.rC(C.gE('f-sr_time_'+i).parentNode,'hidden');"
                            . "C.gE('f-sr_time_'+i).nextSibling.innerHTML = sections[s].srt[i];"
                        . "}"
                    . "}"
                . "}else{"
                    . "C.rC(C.gE('f-sr_preferred').parentNode,'hidden');"
                . "}"
                . "if((sections[s].f&0x0400)==0x0400){"
                    . "C.rC(C.gE('f-sr_conflicts').parentNode,'hidden');"
                . "}"
            . "}";
    }
    $js .= "};"
        . "function participationSelected(){"
            . "var c=C.gE('f-participation').value;"
            // Live 
            . "video=c;"
            . "music=c;"
            . "sectionSelected();"
        . "};"
        . "function memberSelected(){"
            . "var v=C.gE('f-member_id').value;"
            . "for(var i=1;i<=8;i++){"
                . "C.aC(C.gE('line-title-'+i).previousSibling,'hidden');"
                . "C.aC(C.gE('line-title-'+i),'hidden');"
            . "}"
            . "if(members[v]!=null&&members[v]['s']==1&&members[v]!=null&&members[v]['r']==1){"
                // Show message about register via link
                . "C.rC(C.gE('member_notallowed'),'hidden');"
                . "C.aC(C.gE('member_break'),'hidden');"
                . "C.aC(C.gE('addregform_submit_buttons'),'hidden');"
                . "C.aC(C.gE('line-notes'),'hidden');"
                . "C.aC(C.gE('line-notes').previousSibling,'hidden');"
            . "}else if(members[v]!=null&&members[v]['s']==1){"
                . "sectionSelected();"
                . "C.aC(C.gE('member_notallowed'),'hidden');"
                . "C.rC(C.gE('line-notes'),'hidden');"
                . "C.rC(C.gE('line-notes').previousSibling,'hidden');"
                . "C.rC(C.gE('member_break'),'hidden');"
                . "C.rC(C.gE('addregform_submit_buttons'),'hidden');"
            . "}else{"
                . "C.aC(C.gE('member_notallowed'),'hidden');"
                . "C.aC(C.gE('member_break'),'hidden');"
                . "C.aC(C.gE('addregform_submit_buttons'),'hidden');"
                . "C.aC(C.gE('line-notes'),'hidden');"
                . "C.aC(C.gE('line-notes').previousSibling,'hidden');"
            . "}"
        . "};"
        . "function classSelected(sid){"
            . "var c=C.gE('f-section-'+sid+'-class').value;";
    if( ($festival['flags']&0x12) == 0x02 ) {   // Virtual or Plus enabled for festival
        $js .= "var p=C.gE('f-participation').value;"
            // Check if switching from virtual only class to live or virtual class, reset the participation value
            . "if(cur_cid!=c&&vo[cur_cid]!=null&&vo[c]==null){"
                . "C.gE('f-participation').value=-1;"
                . "p=-1;"
                . "video=0;"
                . "music=0;"
            . "}"
            . "if(p==1){ "
                . "video = 1;"
                . "music = 1;"
            . "}";
    } 
        $js .= "cur_cid=c;"
            . "if(classes[c].s!=null && classes[c].s!='') {"
                . "C.rC(C.gE('f-class_synopsis').parentNode,'hidden');"
                . "C.gE('f-class_synopsis').innerHTML=classes[c].s;"
            . "}else{"
                . "C.aC(C.gE('f-class_synopsis').parentNode,'hidden');"
                . "C.gE('f-class_synopsis').innerHTML='';"
            . "}"
            . $js_set_prices
            . "if(c!=null&&classes[c]!=null){"
                . "for(var i=1;i<=5;i++){"
                    . "if(i<=classes[c].mac){"        // Less than max num competitors
                        . "C.rC(C.gE('f-competitor'+i+'_id').parentNode,'hidden');"
                    . "}else{"
                        . "C.aC(C.gE('f-competitor'+i+'_id').parentNode,'hidden');"
                    . "}"
                    . "if(i<=classes[c].mic){"        // Less than min num competitors
                        . "C.aC(C.gE('f-competitor'+i+'_id').parentNode,'required');"
                    . "}else{"
                        . "C.rC(C.gE('f-competitor'+i+'_id').parentNode,'required');"
                    . "}"
                . "}"
                . "if((classes[c].f&0x8000)==0x8000){"
                    . "if(classes[c].mac>1){"
                        . "C.gE('f-competitor1_id').parentNode.firstChild.innerHTML = '1st Group/Ensemble';"
                        . "C.gE('f-competitor2_id').parentNode.firstChild.innerHTML = '2nd Group/Ensemble';"
                        . "C.gE('f-competitor3_id').parentNode.firstChild.innerHTML = '3rd Group/Ensemble';"
                        . "C.gE('f-competitor4_id').parentNode.firstChild.innerHTML = '4th Group/Ensemble';"
                        . "C.gE('f-competitor5_id').parentNode.firstChild.innerHTML = '5th Group/Ensemble';"
                    . "}else{"
                        . "C.gE('f-competitor1_id').parentNode.firstChild.innerHTML = 'Group/Ensemble';"
                    . "}"
                . "}else{"
                    . "if(classes[c].mac>1){"
                        . "C.gE('f-competitor1_id').parentNode.firstChild.innerHTML = '1st {$festival['competitor-label-singular']}';"
                        . "C.gE('f-competitor2_id').parentNode.firstChild.innerHTML = '2nd {$festival['competitor-label-singular']}';"
                        . "C.gE('f-competitor3_id').parentNode.firstChild.innerHTML = '3rd {$festival['competitor-label-singular']}';"
                        . "C.gE('f-competitor4_id').parentNode.firstChild.innerHTML = '4th {$festival['competitor-label-singular']}';"
                        . "C.gE('f-competitor5_id').parentNode.firstChild.innerHTML = '5th {$festival['competitor-label-singular']}';"
                    . "}else{"
                        . "C.gE('f-competitor1_id').parentNode.firstChild.innerHTML = '{$festival['competitor-label-singular']}';"
                    . "}" 
                . "}" 
                . "if((classes[c].f&0x04)==0x04){"
                    . "C.rC(C.gE('f-instrument').parentNode,'hidden');"
                . "}else{"
                    . "C.aC(C.gE('f-instrument').parentNode,'hidden');"
                . "}";
            if( !isset($festival['competitor-group-disable']) || $festival['competitor-group-disable'] != 'yes' ) {
                $js .= "if((classes[c].f&0xC000)==0x4000){"
                    . "C.aC(C.gE('f-competitor1_id').lastChild,'hidden');"
                    . "C.aC(C.gE('f-competitor2_id').lastChild,'hidden');"
                    . "C.aC(C.gE('f-competitor3_id').lastChild,'hidden');"
                    . "C.aC(C.gE('f-competitor4_id').lastChild,'hidden');"
                    . "C.aC(C.gE('f-competitor5_id').lastChild,'hidden');"
                . "}else{"
                    . "C.rC(C.gE('f-competitor1_id').lastChild,'hidden');"
                    . "C.rC(C.gE('f-competitor2_id').lastChild,'hidden');"
                    . "C.rC(C.gE('f-competitor3_id').lastChild,'hidden');"
                    . "C.rC(C.gE('f-competitor4_id').lastChild,'hidden');"
                    . "C.rC(C.gE('f-competitor5_id').lastChild,'hidden');"
                . "}" 
                . "if((classes[c].f&0xC000)==0x8000){"
                    . "C.aC(C.gE('f-competitor1_id').lastChild.previousSibling,'hidden');"
                    . "C.aC(C.gE('f-competitor2_id').lastChild.previousSibling,'hidden');"
                    . "C.aC(C.gE('f-competitor3_id').lastChild.previousSibling,'hidden');"
                    . "C.aC(C.gE('f-competitor4_id').lastChild.previousSibling,'hidden');"
                    . "C.aC(C.gE('f-competitor5_id').lastChild.previousSibling,'hidden');"
                . "}else{"
                    . "C.rC(C.gE('f-competitor1_id').lastChild.previousSibling,'hidden');"
                    . "C.rC(C.gE('f-competitor2_id').lastChild.previousSibling,'hidden');"
                    . "C.rC(C.gE('f-competitor3_id').lastChild.previousSibling,'hidden');"
                    . "C.rC(C.gE('f-competitor4_id').lastChild.previousSibling,'hidden');"
                    . "C.rC(C.gE('f-competitor5_id').lastChild.previousSibling,'hidden');"
                . "}"; 
            }
            if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x8000) ) {
                $js .= "if((classes[c].f&0x403000)>0){"
                    . "C.rC(C.gE('f-accompanist_customer_id').parentNode,'hidden');"
                    . "if((classes[c].f&0x1000)>0){"
                        . "C.aC(C.gE('f-accompanist_customer_id').parentNode,'required');"
                    . "}else{"
                        . "C.rC(C.gE('f-accompanist_customer_id').parentNode,'required');"
                    . "}"
                . "}else{"
                    . "C.aC(C.gE('f-accompanist_customer_id').parentNode,'hidden');"
                    . "C.aC(C.gE('f-accompanist_first').parentNode,'hidden');"
                    . "C.aC(C.gE('f-accompanist_last').parentNode,'hidden');"
                    . "C.aC(C.gE('f-accompanist_email').parentNode,'hidden');"
                    . "C.aC(C.gE('f-accompanist_phone').parentNode,'hidden');"
                . "}";
            }
            // Setup titles
            $js .= "for(var i=1;i<=8;i++){"
                    . "if(i<=classes[c].mat){"        // Less than max num titles
                        . "C.rC(C.gE('line-title-'+i).previousSibling,'hidden');"
                        . "C.rC(C.gE('line-title-'+i),'hidden');"
                        . "C.rC(C.gE('f-title'+i).parentNode,'hidden');"
                        . "C.rC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'hidden');"
                        . "if(classes[c]!=null&&(classes[c].tf&0x0C00)>0){"
                            . "C.rC(C.gE('f-opus'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-opus'+i).parentNode,'hidden');"
                        . "}"
                        . "if(classes[c]!=null&&(classes[c].f&0x0C000000)>0){"
                            . "C.rC(C.gE('f-movements'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-movements'+i).parentNode,'hidden');"
                        . "}"
                        . "if(classes[c]!=null&&(classes[c].tf&0xC000)>0){"
                            . "C.rC(C.gE('f-musical'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-musical'+i).parentNode,'hidden');"
                        . "}"
                        . "if(classes[c]!=null&&(classes[c].f&0x30000000)>0){"
                            . "C.rC(C.gE('f-composer'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-composer'+i).parentNode,'hidden');"
                        . "}"
                        . "if(classes[c]!=null&&(classes[c].tf&0x0C0000)>0){"
                            . "C.rC(C.gE('f-arranger'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-arranger'+i).parentNode,'hidden');"
                        . "}"
                        . "if(classes[c]!=null&&(classes[c].tf&0x03)>0){"
                            . "C.rC(C.gE('f-source'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-source'+i).parentNode,'hidden');"
                        . "}"
                        . "if(i<=classes[c].mit){"
                            . "C.aC(C.gE('f-title'+i).parentNode,'required');"
                            . "C.aC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'required');"
                            . "if(classes[c]!=null&&(classes[c].tf&0x0400)>0){"
                                . "C.aC(C.gE('f-opus'+i).parentNode,'required');"
                            . "}else{"
                                . "C.rC(C.gE('f-opus'+i).parentNode,'required');"
                            . "}"
                            . "if(classes[c]!=null&&(classes[c].f&0x04000000)>0){"
                                . "C.aC(C.gE('f-movements'+i).parentNode,'required');"
                            . "}else{"
                                . "C.rC(C.gE('f-movements'+i).parentNode,'required');"
                            . "}"
                            . "if(classes[c]!=null&&(classes[c].tf&0x4000)>0){"
                                . "C.aC(C.gE('f-musical'+i).parentNode,'required');"
                            . "}else{"
                                . "C.rC(C.gE('f-musical'+i).parentNode,'required');"
                            . "}"
                            . "if(classes[c]!=null&&(classes[c].f&0x10000000)>0){"
                                . "C.aC(C.gE('f-composer'+i).parentNode,'required');"
                            . "}else{"
                                . "C.rC(C.gE('f-composer'+i).parentNode,'required');"
                            . "}"
                            . "if(classes[c]!=null&&(classes[c].tf&0x040000)>0){"
                                . "C.aC(C.gE('f-arranger'+i).parentNode,'required');"
                            . "}else{"
                                . "C.rC(C.gE('f-arranger'+i).parentNode,'required');"
                            . "}"
                            . "if(classes[c]!=null&&(classes[c].tf&0x01)>0){"
                                . "C.aC(C.gE('f-source'+i).parentNode,'required');"
                            . "}else{"
                                . "C.rC(C.gE('f-source'+i).parentNode,'required');"
                            . "}"
                        . "}else{"
                            . "C.rC(C.gE('f-title'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'required');"
                            . "C.rC(C.gE('f-opus'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-movements'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-musical'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-composer'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-arranger'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-source'+i).parentNode,'required');"
                        . "}"
                        . "C.qS('label[for=\"f-title'+i+'\"]').innerText=(classes[c].tiL!=null?classes[c].tiL:'" 
                            . (isset($festival['registration-title-label']) && $festival['registration-title-label'] != '' ? $festival['registration-title-label'] : 'Title') 
                            . "');"
                        . "C.qS('label[for=\"f-opus'+i+'\"]').innerText=(classes[c].opL!=null?classes[c].opL:'" 
                            . (isset($festival['registration-opus-label']) && $festival['registration-opus-label'] != '' ? $festival['registration-opus-label'] : 'Opus') 
                            . "');"
                        . "C.qS('label[for=\"f-movements'+i+'\"]').innerText=(classes[c].moL!=null?classes[c].moL:'" 
                            . (isset($festival['registration-movements-label']) && $festival['registration-movements-label'] != '' ? $festival['registration-movements-label'] : 'Movements') 
                            . "');"
                        . "C.qS('label[for=\"f-musical'+i+'\"]').innerText=(classes[c].muL!=null?classes[c].muL:'" 
                            . (isset($festival['registration-musical-label']) && $festival['registration-musical-label'] != '' ? $festival['registration-musical-label'] : 'Musical') 
                            . "');"
                        . "C.qS('label[for=\"f-composer'+i+'\"]').innerText=(classes[c].coL!=null?classes[c].coL:'" 
                            . (isset($festival['registration-composer-label']) && $festival['registration-composer-label'] != '' ? $festival['registration-composer-label'] : 'Composer') 
                            . "');"
                        . "C.qS('label[for=\"f-arranger'+i+'\"]').innerText=(classes[c].arL!=null?classes[c].arL:'" 
                            . (isset($festival['registration-arranger-label']) && $festival['registration-arranger-label'] != '' ? $festival['registration-arranger-label'] : 'Arranger') 
                            . "');"
                        . "C.qS('label[for=\"f-source'+i+'\"]').innerText=(classes[c].soL!=null?classes[c].soL:'" 
                            . (isset($festival['registration-source-label']) && $festival['registration-source-label'] != '' ? $festival['registration-source-label'] : 'Source') 
                            . "');"
                        . "C.qS('label[for=\"f-artwork'+i+'\"]').innerText=(classes[c].atL!=null?classes[c].atL:'" 
                            . (isset($festival['registration-artwork-label']) && $festival['registration-artwork-label'] != '' ? $festival['registration-artwork-label'] : 'Artword (PNG/JPG/PDF)') 
                            . "');"
                        . "C.qS('label[for=\"f-document'+i+'\"]').innerText=(classes[c].doL!=null?classes[c].doL:'" 
                            . (isset($festival['registration-document-label']) && $festival['registration-document-label'] != '' ? $festival['registration-document-label'] : 'Document (PDF)') 
                            . "');"
                        . "C.qS('label[for=\"f-word_line_count'+i+'\"]').innerText=(classes[c].woL!=null?classes[c].woL:'" 
                            . (isset($festival['registration-word_line_count-label']) && $festival['registration-word_line_count-label'] != '' ? $festival['registration-word_line_count-label'] : 'Word/Line Count') 
                            . "');"
                        . "if((classes[c].f&0x010000)==0x010000){"
                            . "C.aC(C.gE('f-video_url'+i).parentNode,'required');"
                        . "}else{"
                            . "C.rC(C.gE('f-video_url'+i).parentNode,'required');"
                        . "}"
                        . "if((video==1||vo[c]!=null)&&(classes[c]==null||(classes[c].f&0x020000)==0)){"
                            . "C.rC(C.gE('f-video_url'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-video_url'+i).parentNode,'hidden');"
                        . "}"
                        . "if(((music==1||vo[c]!=null)&&(classes[c].f&0x100000)==0x100000)"
                            . "||(music==0&&(classes[c].tf&0x400000)==0x400000)"
                            . "){"
                            . "C.aC(C.gE('f-music_orgfilename'+i).parentNode,'required');"
                        . "}else{"
                            . "C.rC(C.gE('f-music_orgfilename'+i).parentNode,'required');"
                        . "}"
                        . "if(((music==1||vo[c]!=null)&&(classes[c]==null||(classes[c].f&0x200000)==0))"
                            . "||(music==0&&(classes[c].tf&0xC00000)>0)"
                            . "){"
                            . "C.rC(C.gE('f-music_orgfilename'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-music_orgfilename'+i).parentNode,'hidden');"
                        . "}"
                        . "if((classes[c].f&0x01000000)==0x01000000){"
                            . "C.aC(C.gE('f-backtrack'+i).parentNode,'required');"
                        . "}else{"
                            . "C.rC(C.gE('f-backtrack'+i).parentNode,'required');"
                        . "}";
            if( $args['display'] != 'view' ) {
                $js .= "if((classes[c].f&0x400000)>0){"// Accompanist or Backtrack option
                    . "C.rC(C.gE('f-backtrack_option'+i).parentNode,'hidden');"
                    . "if(C.gE('f-backtrack_option'+i).checked==true){"
                        . "C.rC(C.gE('f-backtrack'+i).parentNode,'hidden');"
                    . "}else{"
                        . "C.aC(C.gE('f-backtrack'+i).parentNode,'hidden');"
                    . "}";
            }
                    $js .= "}else if((classes[c].f&0x03000000)>0){"
                            . "C.rC(C.gE('f-backtrack'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-backtrack_option'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.aC(C.gE('f-backtrack'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-backtrack_option'+i).parentNode,'hidden');"
                        . "}"
                        . "if((classes[c].tf&0x0100)==0x0100){"
                            . "C.aC(C.gE('f-artwork'+i).parentNode,'required');"
                        . "}else{"
                            . "C.rC(C.gE('f-artwork'+i).parentNode,'required');"
                        . "}"
                        . "if((classes[c].tf&0x40)==0x40){"
                            . "C.aC(C.gE('f-document'+i).parentNode,'required');"
                            . "C.aC(C.gE('f-word_line_count'+i).parentNode,'required');"
                        . "}else{"
                            . "C.rC(C.gE('f-document'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-word_line_count'+i).parentNode,'required');"
                        . "}"
/*                        . "if((classes[c].tf&0xC00000)==0x400000){"
                            . "C.rC(C.gE('f-music_orgfilename'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-music_orgfilename'+i).parentNode,'required');"
                        . "}else if((classes[c].tf&0xC00000)==0x800000){"
                            . "C.rC(C.gE('f-music_orgfilename'+i).parentNode,'required');"
                            . "C.rC(C.gE('f-music_orgfilename'+i).parentNode,'hidden');"
                        . "}else{"
                            . "C.rC(C.gE('f-music_orgfilename'+i).parentNode,'required');"
                            . "C.aC(C.gE('f-music_orgfilename'+i).parentNode,'hidden');"
                        . "}" */
                        . "if((classes[c].tf&0x00C0)>0&&(classes[c].tf&0x0300)>0){"  // Both artwork and document enabled
                            . "C.rC(C.gE('f-artwork'+i).parentNode,'hidden');"
                            . "C.rC(C.gE('f-document'+i).parentNode,'hidden');"
                            . "C.rC(C.gE('f-word_line_count'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'hidden');"
                        . "}else if((classes[c].tf&0x00C0)>0){" // Show only document/word count
                            . "C.aC(C.gE('f-artwork'+i).parentNode,'hidden');"
                            . "C.rC(C.gE('f-document'+i).parentNode,'hidden');"
                            . "C.rC(C.gE('f-word_line_count'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'hidden');"
                        . "}else if((classes[c].tf&0x0300)>0){" // Show artwork only
                            . "C.rC(C.gE('f-artwork'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-document'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-word_line_count'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'hidden');"
                        . "}else{" // Hide artwork and document
                            . "C.aC(C.gE('f-artwork'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-document'+i).parentNode,'hidden');"
                            . "C.aC(C.gE('f-word_line_count'+i).parentNode,'hidden');"
                            . "C.rC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'hidden');"
                        . "}"
                    . "}else{"
                        . "C.aC(C.gE('line-title-'+i).previousSibling,'hidden');"
                        . "C.aC(C.gE('line-title-'+i),'hidden');"
                        . "C.aC(C.gE('f-title'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-opus'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-movements'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-musical'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-composer'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-arranger'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-source'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-perf_time'+i+'-min').parentNode.parentNode,'hidden');"
                        . "C.aC(C.gE('f-video_url'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-music_orgfilename'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-backtrack_option'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-backtrack'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-artwork'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-document'+i).parentNode,'hidden');"
                        . "C.aC(C.gE('f-word_line_count'+i).parentNode,'hidden');"
                    . "}"
                    . "C.gE('f-title'+i).readOnly=false;"
                    . "C.gE('f-opus'+i).readOnly=false;"
                    . "C.gE('f-movements'+i).readOnly=false;"
                    . "C.gE('f-musical'+i).readOnly=false;"
                    . "C.gE('f-composer'+i).readOnly=false;"
                    . "C.gE('f-arranger'+i).readOnly=false;"
                    . "C.gE('f-source'+i).readOnly=false;"
                    . "C.gE('f-title'+i).disabled=false;"
                    . "C.gE('f-opus'+i).disabled=false;"
                    . "C.gE('f-movements'+i).disabled=false;"
                    . "C.gE('f-musical'+i).disabled=false;"
                    . "C.gE('f-composer'+i).disabled=false;"
                    . "C.gE('f-arranger'+i).disabled=false;"
                    . "C.gE('f-source'+i).disabled=false;"
                    . "C.gE('f-perf_time'+i+'-min').disabled=false;"
                    . "if(C.gE('f-perf_time'+i+'-sec')!=null){"
                        . "C.gE('f-perf_time'+i+'-sec').disabled=false;"
                    . "}"
                    . "C.gE('f-artwork'+i).disabled=false;"
                    . "C.gE('f-document'+i).disabled=false;"
                    . "C.gE('f-word_line_count'+i).disabled=false;"
                    . "if(classes[c]!=null&&(classes[c].f&0x10)==0x10&&classes[c].opt!=null){"
                        . "if(classes[c].opt['title'+i]!=null&&classes[c].opt['title'+i]!=''){"
                            . "C.gE('f-title'+i).value=classes[c].opt['title'+i];"
                            . "C.gE('f-title'+i).readOnly=true;"
                            . "C.gE('f-title'+i).disabled=true;"
                        . "}" 
                        . "if(classes[c].opt['opus'+i]!=null&&classes[c].opt['opus'+i]!=''){"
                            . "C.gE('f-opus'+i).value=classes[c].opt['opus'+i];"
                            . "C.gE('f-opus'+i).readOnly=true;"
                            . "C.gE('f-opus'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['movements'+i]!=null&&classes[c].opt['movements'+i]!=''){"
                            . "C.gE('f-movements'+i).value=classes[c].opt['movements'+i];"
                            . "C.gE('f-movements'+i).readOnly=true;"
                            . "C.gE('f-movements'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['musical'+i]!=null&&classes[c].opt['musical'+i]!=''){"
                            . "C.gE('f-musical'+i).value=classes[c].opt['musical'+i];"
                            . "C.gE('f-musical'+i).readOnly=true;"
                            . "C.gE('f-musical'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['composer'+i]!=null&&classes[c].opt['composer'+i]!=''){"
                            . "C.gE('f-composer'+i).value=classes[c].opt['composer'+i];"
                            . "C.gE('f-composer'+i).readOnly=true;"
                            . "C.gE('f-composer'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['arranger'+i]!=null&&classes[c].opt['arranger'+i]!=''){"
                            . "C.gE('f-arranger'+i).value=classes[c].opt['arranger'+i];"
                            . "C.gE('f-arranger'+i).readOnly=true;"
                            . "C.gE('f-arranger'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['source'+i]!=null&&classes[c].opt['source'+i]!=''){"
                            . "C.gE('f-source'+i).value=classes[c].opt['source'+i];"
                            . "C.gE('f-source'+i).readOnly=true;"
                            . "C.gE('f-source'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['perf_time'+i]!=null&&classes[c].opt['perf_time'+i]!=''){"
                            . "var n=parseInt(classes[c].opt['perf_time'+i]);"
                            . "if(n>0){"
                                . "C.gE('f-perf_time'+i+'-min').value=Math.floor(n/60);"
                                . "C.gE('f-perf_time'+i+'-min').disabled=true;"
                                . "C.gE('f-perf_time'+i+'-sec').value=Math.ceil((n%60)/5)*5;"
                                . "C.gE('f-perf_time'+i+'-sec').disabled=true;"
                            . "}"
                        . "}"
                        . "if(classes[c].opt['artwork'+i]!=null&&classes[c].opt['artwork'+i]!=''){"
                            . "C.gE('f-source'+i).value=classes[c].opt['artwork'+i];"
                            . "C.gE('f-source'+i).readOnly=true;"
                            . "C.gE('f-source'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['document'+i]!=null&&classes[c].opt['document'+i]!=''){"
                            . "C.gE('f-source'+i).value=classes[c].opt['document'+i];"
                            . "C.gE('f-source'+i).readOnly=true;"
                            . "C.gE('f-source'+i).disabled=true;"
                        . "}"
                        . "if(classes[c].opt['word_line_count'+i]!=null&&classes[c].opt['word_line_count'+i]!=''){"
                            . "C.gE('f-source'+i).value=classes[c].opt['word_line_count'+i];"
                            . "C.gE('f-source'+i).readOnly=true;"
                            . "C.gE('f-source'+i).disabled=true;"
                        . "}"
                    . "}"
                . "}"; // End of processing titles
    if( $questions > 0 ) {
        $js .= "C.aC(C.gE('questions_line'),'hidden');"
            . "for(var i=1;i<=3;i++){"
                . "let e=C.gE('f-questionflags'+i);"
                . "if((classes[c].qf&(1<<(i-1)))>0){"
                    . "C.rC(C.gE('f-questionflags'+i).parentNode,'hidden');"
                    . "C.rC(C.gE('questions_line'),'hidden');"
                . "}else if(e!=null){"
                    . "C.aC(e.parentNode,'hidden');"
                . "}"
            . "}";
    }
    $js .= "}"
        . "};"
        . "function competitorSelected(c) {"
            . "var t=C.gE('f-competitor'+c+'_id').value;"
//            . "var e=C.gE('f-competitor'+c+'_edit');"
            . "if(t==-1){"
                . "C.gE('f-action').value='addcompetitor';"
                . "var f=C.gE('addregform');"
                . "f.action='{$request['ssl_domain_base_url']}/account/musicfestival/{$festival['permalink']}/competitors?add=individual';"
                . "f.submit();"
            . "} "
            . "else if(t==-2){"
                . "C.gE('f-action').value='addcompetitor';"
                . "var f=C.gE('addregform');"
                . "f.action='{$request['ssl_domain_base_url']}/account/musicfestival/{$festival['permalink']}/competitors?add=group';"
                . "f.submit();"
            . "}"
        . "};"
        . "function competitorEdit(c){"
            . "var t=C.gE('f-competitor'+c+'_id').value;"
            . "if(t>0){"
                . "C.gE('f-action').value='editcompetitor';"
                . "var f=C.gE('addregform');"
                . "var i=C.aE('input','f-competitor_id','hidden');"
                . "i.setAttribute('name','f-competitor_id');"
                . "i.setAttribute('value',t);"
                . "f.appendChild(i);"
                . "f.action='{$request['ssl_domain_base_url']}/account/musicfestival/{$festival['permalink']}/competitors';"
                . "f.submit();"
            . "}"
        . "};"
        . "function formCancel(){"
            . "var f=C.gE('addregform');"
            . "C.gE('f-action').value='cancel';"
            . "f.submit();"
        . "};"
        . "async function formSubmit(){"
            . "C.gE('f-action').value='update';"
            . "const form = C.gE('addregform');"
            . "let formData = new FormData(form);"
            . "formData.append(\"festival-id\",\"{$festival['id']}\");"
            . "try {";
    if( isset($args['display']) && $args['display'] == 'recommendation-registration' 
        && (!isset($registration['registration_id']) || $registration['registration_id'] == 0) 
        && isset($request['uri_split'][4]) 
        ) {
               $js .= "formData.append('acthook','yes');"
                    . "const rc = await fetch(\"${request['ssl_domain_base_url']}/cpi/ciniki/musicfestivals/registrationSave/{$request['uri_split'][3]}/{$request['uri_split'][4]}\", {";
    } else {
               $js .= "const rc = await fetch(\"${request['ssl_domain_base_url']}/cpi/ciniki/musicfestivals/registrationSave\", {";
    }
               $js .= "method: \"POST\","
                    . "body: formData, "
                    . "});"
                . "let rsp = await rc.json();"
                . "if( rsp.errors != null ) {"
                    . "C.gE('form-errors-msg').innerHTML = rsp.errors.replace(/\\n/, \"<br>\");"
                    . "C.rC(C.gE('form-errors'), 'hidden');"
                    . "C.gE('form-errors').scrollIntoView();"
                . "}else if( rsp.stat == 'ok' && rsp['return-url'] != null ) {"
                    . "window.location.href = rsp['return-url'];"
                . "}"
            . "} catch (e) {"
                . "console.error(e);"
                . "C.gE('form-errors-msg').innerHTML = 'Error with submission, please try again or contact us for help.';"
                . "C.rC(C.gE('form-errors'), 'hidden');"
                . "C.gE('form-errors').scrollIntoView();"
            . "}"
        . "};"
        . "function teacherSelected(){"
            . "var t=C.gE('f-teacher_customer_id').value;"
            . "if(t==-1){"
                . "C.rC(C.gE('f-teacher_first').parentNode,'hidden');"
                . "C.rC(C.gE('f-teacher_last').parentNode,'hidden');"
                . "C.rC(C.gE('f-teacher_phone').parentNode,'hidden');"
                . "C.rC(C.gE('f-teacher_email').parentNode,'hidden');"
            . "}else{"
                . "C.aC(C.gE('f-teacher_first').parentNode,'hidden');"
                . "C.aC(C.gE('f-teacher_last').parentNode,'hidden');"
                . "C.aC(C.gE('f-teacher_phone').parentNode,'hidden');"
                . "C.aC(C.gE('f-teacher_email').parentNode,'hidden');"
            . "}"
        . "}; "
        . "function accompanistSelected(){"
            . "var t=C.gE('f-accompanist_customer_id').value;"
            . "if(t==-1){"
                . "C.rC(C.gE('f-accompanist_first').parentNode,'hidden');"
                . "C.rC(C.gE('f-accompanist_last').parentNode,'hidden');"
                . "C.rC(C.gE('f-accompanist_phone').parentNode,'hidden');"
                . "C.rC(C.gE('f-accompanist_email').parentNode,'hidden');"
            . "}else{"
                . "C.aC(C.gE('f-accompanist_first').parentNode,'hidden');"
                . "C.aC(C.gE('f-accompanist_last').parentNode,'hidden');"
                . "C.aC(C.gE('f-accompanist_phone').parentNode,'hidden');"
                . "C.aC(C.gE('f-accompanist_email').parentNode,'hidden');"
            . "}"
        . "};"
        . "function backtrackShow(i){"
            . "C.rC(C.gE('f-backtrack'+i).parentNode,'hidden');"
        . "}";
    if( $tlflags > 0 ) {
        $js .= "function searchTitles(e,i){"
            // Create the element to show the search results
            . "var sr=C.gE('f-title'+i+'_search');"
            . "if(sr==null){sr=C.aE('div','f-title'+i+'_search','search-results','<table><tbody><tr><td>Loading...</td></tr></tbody></table>');C.gE('f-title'+i).parentNode.appendChild(sr);}"
            . "lS++;"       // iteration number live search
            . "var cS=lS;"  // keep track of current search iteration
            . "var v=C.gE('f-title'+i).value;"
            . "var sid=C.gE('f-section').value;"
            . "var c=C.gE('f-section-'+sid+'-class').value;"
            . "C.getBg('{$request['ssl_domain_base_url']}/cpi/ciniki/musicfestivals/classTitleSearch',{'class_id':c,'t':i,'s':v,'f':classes[c].f,'tf':classes[c].tf},function(rsp){"
                // Display results if current search results are the most recent
                . "if(cS==lS){"
                    . "if(rsp.titles!=null&&rsp.titles.length>0){"
                        . "lDS=rsp.titles;"
                        . "C.rC(sr,'hidden');"
                        . "var tb=C.aE('tbody');"
                        . "for(var j in rsp.titles){"
                            . "var tr=C.aE('tr','','clickable','','selectTitle(event,'+i+','+j+');');"
                            . "var td=C.aE('td','','clickable',rsp.titles[j].fulltitle);"
//                            . "td.setAttribute('onclick','selectTitle(event,'+j+');');"
                            . "tr.appendChild(td);"
                            . "tb.appendChild(tr);"
                        . "}"
                        . "var table=C.aE('table');"
                        . "table.appendChild(tb);"
                        . "sr.replaceChildren(table);"
                    . "}else{"
                        . "C.aC(sr,'hidden');"
                        . "lDS=null;"
                    . "}"
                . "}"
                . "});"
        . "};"
        . "function selectTitle(e,i,j){"
            . "if(lDS!=null&&lDS[j]!=null){"
                . "C.gE('f-title'+i).value=lDS[j].title;"
                . "C.gE('f-opus'+i).value=lDS[j].opus;"
                . "C.gE('f-movements'+i).value=lDS[j].movements;"
                . "C.gE('f-musical'+i).value=lDS[j].musical;"
                . "C.gE('f-composer'+i).value=lDS[j].composer;"
                . "C.gE('f-arranger'+i).value=lDS[j].arranger;"
                . "C.gE('f-source'+i).value=lDS[j].source;"
                . "C.aC(C.gE('f-title'+i+'_search'),'hidden');"
            . "}"
        . "};"
        . "function hideTitles(e,i){"
            . "lS=0;"
            . "setTimeout(()=>{C.aC(C.gE('f-title'+i+'_search'),'hidden');}, 250);"
        . "};"
        . "";
    }

    $rsp = array('stat'=>'ok', 'fields'=>$fields, 'js'=>$js, 'sections'=>$sections);
    if( isset($selected_section) ) {
        $rsp['selected_section'] = $selected_section;
    }
    if( isset($selected_class) ) {
        $rsp['selected_class'] = $selected_class;
    }
    if( isset($selected_member) ) {
        $rsp['selected_member'] = $selected_member;
    }
    return $rsp;
}
?>
