<?php
//
// Description
// ===========
// This method will return all the information about an section.
//
// Arguments
// ---------
// api_key:
// auth_token:
// tnid:         The ID of the tenant the section is attached to.
// section_id:          The ID of the section to get the details for.
//
// Returns
// -------
// 
function ciniki_musicfestivals_certificatesPDF($ciniki) {
    //
    // Find all the required and optional arguments
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'prepareArgs');
    $rc = ciniki_core_prepareArgs($ciniki, 'no', array(
        'tnid'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Tenant'),
        'festival_id'=>array('required'=>'yes', 'blank'=>'no', 'name'=>'Festival'),
        'schedulesection_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Section'),
        'division_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Division'),
        'timeslot_id'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Timeslot'),
        'names'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Name Format'),
        'ipv'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'In Person/Virtual'),
        'background'=>array('required'=>'no', 'blank'=>'yes', 'name'=>'Background'),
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
    $rc = ciniki_musicfestivals_checkAccess($ciniki, $args['tnid'], 'ciniki.musicfestivals.certificatesPDF');
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }

    //
    // Load tenant settings
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'private', 'intlSettings');
    $rc = ciniki_tenants_intlSettings($ciniki, $args['tnid']);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $intl_timezone = $rc['settings']['intl-default-timezone'];

    ciniki_core_loadMethod($ciniki, 'ciniki', 'users', 'private', 'dateFormat');
    $date_format = ciniki_users_dateFormat($ciniki, 'php');

    //
    // Load the festival settings
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'festivalLoad');
    $rc = ciniki_musicfestivals_festivalLoad($ciniki, $args['tnid'], $args['festival_id']);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $festival = $rc['festival'];

    //
    // Load adjudicators 
    //
    $strsql = "SELECT adjudicators.id, "
        . "adjudicators.festival_id, "
        . "adjudicators.customer_id, "
        . "customers.first, "
        . "customers.last, "
        . "customers.display_name, "
        . "adjudicators.sig_image_id "
        . "FROM ciniki_musicfestival_adjudicators AS adjudicators "
        . "LEFT JOIN ciniki_customers AS customers ON ("
            . "adjudicators.customer_id = customers.id "
            . "AND customers.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . ") "
        . "WHERE adjudicators.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
        . "AND adjudicators.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'adjudicators', 'fname'=>'id', 
            'fields'=>array('id', 'festival_id', 'customer_id', 'first', 'last', 'name'=>'display_name', 'sig_image_id')),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.324', 'msg'=>'Unable to load adjudicators', 'err'=>$rc['err']));
    }
    $adjudicators = isset($rc['adjudicators']) ? $rc['adjudicators'] : array();

    foreach($adjudicators as $aid => $adjudicator) {
        if( $adjudicator['first'] != '' && $adjudicator['last'] != '' ) {
            $adjudicators[$aid]['name'] = $adjudicator['first'] . ' ' . $adjudicator['last'];
        } elseif( $adjudicator['first'] != '' ) {
            $adjudicators[$aid]['name'] = $adjudicator['first'];
        } elseif( $adjudicator['last'] != '' ) {
            $adjudicators[$aid]['name'] = $adjudicator['last'];
        }
    }

    if( isset($args['schedulesection_id']) && $args['schedulesection_id'] == 'blank' ) {
        $sections = [[
            'id' => 0, 'name' => '',
            'divisions' => [[
                'id' => 0, 'name' => '', 'date' => '', 'adjudicator_id' => 0,
                'timeslots' => [[
                    'id' => 0, 'name' => '', 'time' => '', 'groupname' => '', 
                    'class_code' => '', 'class_name' => '', 'category_name' => '', 'syllabus_section_name' => '', 'description' => '',
                    'registrations' => [[
                        'id' => 0, 'name' => '', 'num_people' => 1,
                        'title1' => '',
                        'class_code' => '', 
                        'class_name' => '',
                        'class_cert_name' => '',
                        'category_name' => '',
                        'syllabus_section_name' => '',
                        'participation' => 0,
                        'competitor2_id' => 0,
                        'competitor3_id' => 0,
                        'competitor4_id' => 0,
                        'competitor5_id' => 0,
                        'mark' => '',
                        'level' => '',
                        'placement' => '',
                        ]],
                    ]],
                ]],
            ]];

    } else {
        //
        // Load the schedule sections, divisions, timeslots, classes, registrations
        //
        $strsql = "SELECT ssections.id AS section_id, "
            . "ssections.name AS section_name, "
            . "IFNULL(arefs.adjudicator_id, 0) AS adjudicator_id, "
//        if( ciniki_core_checkModuleFlags($ciniki, 'ciniki.musicfestivals', 0x0800) ) {
//            $strsql .= "divisions.adjudicator_id, ";
//        } else {
//            $strsql .= "ssections.adjudicator1_id AS adjudicator_id, ";
//        }
//        $strsql .= 
            . "divisions.id AS division_id, "
            . "divisions.name AS division_name, "
            . "DATE_FORMAT(divisions.division_date, '%W, %M %D, %Y') AS division_date_text, "
            . "IFNULL(DATE_FORMAT(divisions.division_date, '%M %D, %Y'), '') AS timeslot_date_text, "
            . "timeslots.id AS timeslot_id, "
            . "timeslots.name AS timeslot_name, "
            . "timeslots.groupname AS timeslot_groupname, "
            . "TIME_FORMAT(timeslots.slot_time, '%l:%i %p') AS slot_time_text, "
            . "timeslots.name AS timeslot_name, "
            . "timeslots.description, "
            . "registrations.id AS reg_id, ";
        if( isset($festival['certificates-include-pronouns']) && $festival['certificates-include-pronouns'] == 'yes' ) {
            $strsql .= "registrations.pn_private_name AS display_name, ";
        } else {
            $strsql .= "registrations.private_name AS display_name, ";
        }
        $strsql .= "registrations.title1, "
            . "registrations.participation, "
            . "registrations.mark, "
            . "registrations.flags, "
            . "registrations.placement, "
            . "registrations.level, "
            . "IFNULL(classes.code, '') AS class_code, "
            . "IFNULL(classes.name, '') AS class_name, "
            . "IFNULL(classes.cert_name, '') AS class_cert_name, "
            . "IFNULL(categories.name, '') AS category_name, "
            . "IFNULL(sections.name, '') AS syllabus_section_name, "
            . "IFNULL(registrations.competitor2_id, 0) AS competitor2_id, "
            . "IFNULL(registrations.competitor3_id, 0) AS competitor3_id, "
            . "IFNULL(registrations.competitor4_id, 0) AS competitor4_id, "
            . "IFNULL(registrations.competitor5_id, 0) AS competitor5_id, "
            . "IFNULL(competitors.num_people, 1) AS num_people "
            . "FROM ciniki_musicfestival_schedule_sections AS ssections "
            . "INNER JOIN ciniki_musicfestival_schedule_divisions AS divisions ON ("
                . "ssections.id = divisions.ssection_id " 
                . "AND divisions.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_adjudicatorrefs AS arefs ON ("
                . "arefs.object = 'ciniki.musicfestivals.scheduledivision' "
                . "AND divisions.id = arefs.object_id "
                . "AND arefs.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_schedule_timeslots AS timeslots ON ("
                . "divisions.id = timeslots.sdivision_id " 
                . "AND timeslots.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_registrations AS registrations ON ("
                . "timeslots.id = registrations.timeslot_id "
                . "AND registrations.status < 70 ";
        if( isset($args['ipv']) && $args['ipv'] == 'inperson' ) {
            $strsql .= "AND registrations.participation = 0 ";
        } elseif( isset($args['ipv']) && $args['ipv'] == 'virtual' ) {
            $strsql .= "AND registrations.participation = 1 ";
        }
        $strsql .= "AND registrations.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_competitors AS competitors ON ("
                . "registrations.competitor1_id = competitors.id "
                . "AND competitors.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_classes AS classes ON ("
                . "registrations.class_id = classes.id "
                . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_categories AS categories ON ("
                . "classes.category_id = categories.id " 
                . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "LEFT JOIN ciniki_musicfestival_sections AS sections ON ("
                . "categories.section_id = sections.id " 
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
                . ") "
            . "WHERE sections.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . "AND sections.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
            . "";
        if( isset($args['schedulesection_id']) && $args['schedulesection_id'] > 0 ) {
            $strsql .= "AND ssections.id = '" . ciniki_core_dbQuote($ciniki, $args['schedulesection_id']) . "' ";
        }
        if( isset($args['division_id']) && $args['division_id'] > 0 ) {
            $strsql .= "AND divisions.id = '" . ciniki_core_dbQuote($ciniki, $args['division_id']) . "' ";
        }
        if( isset($args['timeslot_id']) && $args['timeslot_id'] > 0 ) {
            $strsql .= "AND timeslots.id = '" . ciniki_core_dbQuote($ciniki, $args['timeslot_id']) . "' ";
        }
        if( isset($festival['certificates-sorting']) && $festival['certificates-sorting'] == 'byclass' 
            && (!isset($args['division_id']) || $args['division_id'] == 0) 
            ) {
            $strsql .= "ORDER BY classes.code, slot_time, registrations.timeslot_sequence, registrations.id, adjudicator_id ";
        } else {
            $strsql .= "ORDER BY ssections.sequence, ssections.name, divisions.division_date, divisions.name, slot_time, registrations.timeslot_sequence, registrations.id, adjudicator_id ";
        }
        ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
        $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
            array('container'=>'sections', 'fname'=>'section_id', 
                'fields'=>array('id'=>'section_id', 'name'=>'section_name', 
                    )),
            array('container'=>'divisions', 'fname'=>'division_id', 
                'fields'=>array('id'=>'division_id', 'name'=>'division_name', 'date'=>'division_date_text', //'adjudicator_id',
                    )),
            array('container'=>'timeslots', 'fname'=>'timeslot_id', 
                'fields'=>array('id'=>'timeslot_id', 'name'=>'timeslot_name', 'time'=>'slot_time_text', 'groupname'=>'timeslot_groupname',
                    'class_code', 'class_name', 'category_name', 'syllabus_section_name', 'description', 
                    )),
            array('container'=>'registrations', 'fname'=>'reg_id', 
                'fields'=>array('id'=>'reg_id', 'name'=>'display_name', 'num_people',
                    'title1', 
                    'class_code', 'class_name', 'class_cert_name', 'category_name', 'syllabus_section_name',
                    'competitor2_id', 'competitor3_id', 'competitor4_id', 'competitor5_id', 
                    'participation', 'mark', 'flags', 'placement', 'level', 'timeslot_date_text',
                    )),
            array('container'=>'adjudicators', 'fname'=>'adjudicator_id', 
                'fields'=>array('id'=>'adjudicator_id',
                )),
            ));
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $sections = isset($rc['sections']) ? $rc['sections'] : array();
    }

    //
    // Load the available certificates
    //
    $strsql = "SELECT certificates.id, "
        . "certificates.festival_id, "
        . "certificates.name, "
        . "certificates.image_id, "
        . "certificates.orientation, "
        . "certificates.section_id, "
        . "certificates.min_score, "
        . "certificates.participation, "
        . "fields.id AS field_id, "
        . "fields.name AS field_name, "
        . "fields.field, "
        . "fields.xpos, "
        . "fields.ypos, "
        . "fields.width, "
        . "fields.height, "
        . "fields.font, "
        . "fields.size, "
        . "fields.style, "
        . "fields.align, "
        . "fields.valign, "
        . "fields.color, "
        . "fields.bgcolor, "
        . "fields.text "
        . "FROM ciniki_musicfestival_certificates AS certificates "
        . "LEFT JOIN ciniki_musicfestival_certificate_fields AS fields ON ("
            . "certificates.id = fields.certificate_id "
            . "AND fields.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
            . ") "
        . "WHERE certificates.tnid = '" . ciniki_core_dbQuote($ciniki, $args['tnid']) . "' "
        . "AND certificates.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival_id']) . "' "
        . "ORDER BY certificates.section_id, certificates.min_score DESC, certificates.name "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
    $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'certificates', 'fname'=>'id', 
            'fields'=>array('id', 'festival_id', 'name', 'image_id', 'orientation', 'section_id', 'min_score', 'participation')),
        array('container'=>'fields', 'fname'=>'field_id', 'fields'=>array(
                'id'=>'field_id', 'name'=>'field_name', 'field',
                'xpos', 'ypos', 'width', 'height', 'font', 'size', 'style', 'align', 'valign', 'color', 
                'bgcolor', 'text'),
            ),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.320', 'msg'=>'Unable to load certificates', 'err'=>$rc['err']));
    }
    $avail_certs = isset($rc['certificates']) ? $rc['certificates'] : array();

    $default_cert = null;
    foreach($avail_certs as $cert) {
        $default_cert = $cert;
        if( $cert['participation'] == 40 ) {
            $virtual_plus_cert = $cert;
        } elseif( $cert['participation'] == 30 ) {
            $live_plus_cert = $cert;
        } elseif( $cert['participation'] == 20 ) {
            $virtual_cert = $cert;
        } elseif( $cert['participation'] == 10 ) {
            $live_cert = $cert;
        }
    }

    $filename = 'Certificates';

    //
    // Go through the sections, divisions and classes
    //
    $border = '';
    $certificates = array();
    foreach($sections as $section) {
        //
        // Start a new section
        //
        if( isset($args['schedulesection_id']) && $args['schedulesection_id'] > 0 ) {
            $filename = preg_replace('/[^a-zA-Z0-9_]/', '_', $section['name']) . '_certificates';
        }

        //
        // Output the divisions
        //
        foreach($section['divisions'] as $division) {
            //
            // Skip empty divisions
            //
            if( !isset($division['timeslots']) ) {
                continue;
            }
            
            //
            // Output the timeslots
            //
            foreach($division['timeslots'] as $timeslot) {
                if( !isset($timeslot['registrations']) ) {
                    continue;
                }

                foreach($timeslot['registrations'] as $reg) {
                    //
                    // FIXME: Check appropriate certificate, currently only using the default
                    //
                    $certificate = $default_cert;
                    if( $reg['participation'] == 2 && isset($live_plus_cert) ) {
                        $certificate = $live_plus_cert;
                    } elseif( $reg['participation'] == 1 && isset($virtual_cert) ) {
                        $certificate = $virtual_cert;
                    } elseif( $reg['participation'] == 0 && isset($live_cert) ) {
                        $certificate = $live_cert;
                    }

                    //
                    // Check for best in class flag
                    //
//                    if( ($reg['flags']&0x10) == 0x10 ) {
//                        $reg['placement'] .= ' - Best in Class';
//                    }

                    $num_copies = 1;
                    if( $reg['num_people'] > 0 
                        && isset($festival['certificates-use-group-numpeople']) && $festival['certificates-use-group-numpeople'] == 'yes'
                        ) {
                        $num_copies = intval($reg['num_people']);
                        if( $num_copies < 1 ) {
                            $num_copies = 1;
                        }
                    }
                    if( $reg['competitor2_id'] > 0 ) {
                        $num_copies++;
                    }
                    if( $reg['competitor3_id'] > 0 ) {
                        $num_copies++;
                    }
                    if( $reg['competitor4_id'] > 0 ) {
                        $num_copies++;
                    }
                    if( $reg['competitor5_id'] > 0 ) {
                        $num_copies++;
                    }
                    for($i=0;$i<$num_copies;$i++) {
                        if( isset($args['background']) && $args['background'] == 'no' ) {
                            $certificate['image_id'] = 0;
                        }
                        if( !isset($certificate['fields']) ) {
                            continue;
                        }
                        foreach($certificate['fields'] as $fid => $field) {
                            if( $field['field'] == 'participant' ) {
                                $certificate['fields'][$fid]['text'] = $reg['name'];
                            }
                            elseif( $field['field'] == 'class' || $field['field'] == 'class-group' ) {
                                $class_name = $reg['class_name'];
                                if( $reg['class_cert_name'] != '' ) {
                                    if( isset($festival['certificates-class-format']) 
                                        && preg_match("/^code-/", $festival['certificates-class-format'])
                                        ) {
                                        $class_name = $reg['class_code'] . ' - ' . $reg['class_cert_name'];
                                    } else {
                                        $class_name = $reg['class_cert_name'];
                                    }
                                }
                                elseif( isset($festival['certificates-class-format']) 
                                    && $festival['certificates-class-format'] == 'code-section-category-class' 
                                    ) {
                                    $class_name = $reg['class_code'] . ' - ' . $reg['syllabus_section_name'] . ' - ' . $reg['category_name'] . ' - ' . $reg['class_name']; 
                                } elseif( isset($festival['certificates-class-format']) 
                                    && $festival['certificates-class-format'] == 'section-category-class' 
                                    ) {
                                    $class_name = $reg['syllabus_section_name'] . ' - ' . $reg['category_name'] . ' - ' . $reg['class_name']; 
                                } elseif( isset($festival['certificates-class-format']) 
                                    && $festival['certificates-class-format'] == 'code-category-class' 
                                    ) {
                                    $class_name = $reg['class_code'] . ' - ' . $reg['category_name'] . ' - ' . $reg['class_name']; 
                                } elseif( isset($festival['certificates-class-format']) 
                                    && $festival['certificates-class-format'] == 'category-class' 
                                    ) {
                                    $class_name = $reg['category_name'] . ' - ' . $reg['class_name']; 
                                } elseif( isset($festival['certificates-class-format']) 
                                    && $festival['certificates-class-format'] == 'section-class' 
                                    ) {
                                    $class_name = $reg['syllabus_section_name'] . ' - ' . $reg['class_name']; 
                                } elseif( isset($festival['certificates-class-format']) 
                                    && $festival['certificates-class-format'] == 'code-class' 
                                    ) {
                                    $class_name = $reg['class_code'] . ' - ' . $reg['class_name']; 
                                } else {
                                    $class_name = $reg['class_name']; 
                                }
                                if( $field['field'] == 'class-group' && $timeslot['groupname'] != '' ) {
                                    $class_name .= ' - ' . $timeslot['groupname'];
                                }
//                                if( $field['field'] == 'class-group' && preg_match("/(Group\s+[0-9A-Z])/", $timeslot['name'], $m) ) {
//                                    $class_name .= ' - ' . $m[1];
//                                }
                                if( isset($args['schedulesection_id']) && $args['schedulesection_id'] == 'blank' ) {
                                    $class_name = '';
                                }
                                $certificate['fields'][$fid]['text'] = $class_name;
                            }
                            elseif( $field['field'] == 'syllabus-section' ) {
                                $certificate['fields'][$fid]['text'] = $reg['syllabus_section_name'];
                            }
                            elseif( $field['field'] == 'title' ) {
                                $certificate['fields'][$fid]['text'] = $reg['title1'];
                            }
                            elseif( $field['field'] == 'timeslotdate' ) {
                                $certificate['fields'][$fid]['text'] = $reg['timeslot_date_text'];
                            }
                            elseif( $field['field'] == 'mark' ) {
                                $certificate['fields'][$fid]['text'] = $reg['mark'];
                            }
                            elseif( $field['field'] == 'placement' ) {
                                $certificate['fields'][$fid]['text'] = $reg['placement'];
                            }
                            elseif( $field['field'] == 'level' ) {
                                $certificate['fields'][$fid]['text'] = $reg['level'];
                            }
                            elseif( $field['field'] == 'mark placement level' ) {
                                $field_text = '';
                                if( $reg['mark'] != '' ) { 
                                    $field_text .= ($field_text != '' ? '      ' : '') . 'Mark: ' . $reg['mark'];
                                }
                                if( $reg['placement'] != '' ) { 
                                    $field_text .= ($field_text != '' ? '      ' : '') . 'Placement: ' . $reg['placement'];
                                }
                                if( $reg['level'] != '' ) { 
                                    $field_text .= ($field_text != '' ? '      ' : '') . 'Level: ' . $reg['level'];
                                }
                                $certificate['fields'][$fid]['text'] = $field_text;
                            }
                            elseif( $field['field'] == 'mark-placement-level' ) {
                                $field_text = '';
                                if( $reg['mark'] != '' ) { 
                                    $field_text .= ($field_text != '' ? ' - ' : '') . 'Mark: ' . $reg['mark'];
                                }
                                if( $reg['placement'] != '' ) { 
                                    $field_text .= ($field_text != '' ? ' - ' : '') . 'Placement: ' . $reg['placement'];
                                }
                                if( $reg['level'] != '' ) { 
                                    $field_text .= ($field_text != '' ? ' - ' : '') . 'Level: ' . $reg['level'];
                                }
                                $certificate['fields'][$fid]['text'] = $field_text;
                            }
                            elseif( $field['field'] == 'adjudicator' && isset($reg['adjudicators']) ) {
                                $names = [];
                                foreach($reg['adjudicators'] as $adjudicator) {
                                    if( isset($adjudicators[$adjudicator['id']]['name']) ) {
                                        $names[] = $adjudicators[$adjudicator['id']]['name'];
                                    }
                                }
                                sort($names);
                                $certificate['fields'][$fid]['text'] = implode(', ', $names);
                            }
//                            elseif( $field['field'] == 'adjudicator' && isset($adjudicators[$division['adjudicator_id']]['name']) ) {
//                                $certificate['fields'][$fid]['text'] = $adjudicators[$division['adjudicator_id']]['name'];
//                            }
                            elseif( $field['field'] == 'adjudicatorsig' && isset($reg['adjudicators']) 
                                && count($reg['adjudicators']) == 1 
                                && isset($adjudicators[$reg['adjudicators'][0]['id']]['sig_image_id']) 
                                && $adjudicators[$reg['adjudicators'][0]['id']]['sig_image_id'] > 0
                                ) {
                                $certificate['fields'][$fid]['image_id'] = $adjudicators[$reg['adjudicators'][0]['id']]['sig_image_id'];
                            }
//                            elseif( $field['field'] == 'adjudicatorsig' && isset($adjudicators[$division['adjudicator_id']]['sig_image_id']) && $adjudicators[$division['adjudicator_id']]['sig_image_id'] > 0 ) {
//                                $certificate['fields'][$fid]['image_id'] = $adjudicators[$division['adjudicator_id']]['sig_image_id'];
//                            }
                            elseif( $field['field'] == 'adjudicatorsigorname' ) {
                                if( isset($reg['adjudicators']) && count($reg['adjudicators']) > 1 ) {
                                    $names = [];
                                    foreach($reg['adjudicators'] as $adjudicator) {
                                        if( isset($adjudicators[$adjudicator['id']]['name']) ) {
                                            $names[] = $adjudicators[$adjudicator['id']]['name'];
                                        }
                                    }
                                    sort($names);
                                    $certificate['fields'][$fid]['text'] = implode(', ', $names);
                                } elseif( isset($reg['adjudicators'][0]['id']) && $reg['adjudicators'][0]['id'] > 0 ) {
                                    if( isset($adjudicators[$reg['adjudicators'][0]['id']]['sig_image_id']) && $adjudicators[$reg['adjudicators'][0]['id']]['sig_image_id'] > 0 ) {
                                        $certificate['fields'][$fid]['image_id'] = $adjudicators[$reg['adjudicators'][0]['id']]['sig_image_id'];
                                    } elseif( isset($adjudicators[$reg['adjudicators'][0]['id']]['name']) ) {
                                        $certificate['fields'][$fid]['text'] = $adjudicators[$reg['adjudicators'][0]['id']]['name'];
                                    } else {
                                        $certificate['fields'][$fid]['text'] = '';
                                    }
                                }
                            }
                            elseif( $field['field'] == 'text' ) {
                                $certificate['fields'][$fid]['text'] = str_replace('{_participant_}', $reg['name'], $certificate['fields'][$fid]['text']);
                                $certificate['fields'][$fid]['text'] = str_replace('{_title_}', $reg['title1'], $certificate['fields'][$fid]['text']);
                                $certificate['fields'][$fid]['text'] = str_replace('{_mark_}', $reg['mark'], $certificate['fields'][$fid]['text']);
                                $certificate['fields'][$fid]['text'] = str_replace('{_placement_}', $reg['placement'], $certificate['fields'][$fid]['text']);
                                $certificate['fields'][$fid]['text'] = str_replace('{_level_}', $reg['level'], $certificate['fields'][$fid]['text']);
                            }
                            elseif( $field['field'] == 'conditional-autofill' ) {
                                $text = $certificate['fields'][$fid]['text'];
                                //
                                // Check if autofill is blank and then don't output any text
                                //
                                if( (str_contains($text, '{_participant_}') && $reg['name'] == '')
                                    || (str_contains($text, '{_title_}') && $reg['title1'] == '')
                                    || (str_contains($text, '{_mark_}') && $reg['mark'] == '')
                                    || (str_contains($text, '{_placement_}') && $reg['placement'] == '')
                                    || (str_contains($text, '{_level_}') && $reg['level'] == '')
                                    ) {
                                    $text = '';
                                }
                                $text = str_replace('{_participant_}', $reg['name'], $text);
                                $text = str_replace('{_title_}', $reg['title1'], $text);
                                $text = str_replace('{_mark_}', $reg['mark'], $text);
                                $text = str_replace('{_placement_}', $reg['placement'], $text);
                                $text = str_replace('{_level_}', $reg['level'], $text);
                                $certificate['fields'][$fid]['text'] = $text;
                            }
                        }
                        $certificates[] = $certificate;
                    }
                }
            }
        }
    }

    //
    // Run the template
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'certificatesPDF');
    $rc = ciniki_musicfestivals_templates_certificatesPDF($ciniki, $args['tnid'], array(
        'festival_id' => $args['festival_id'],
        'certificates' => $certificates,
        'background' => isset($args['background']) ? $args['background'] : 'yes',
        ));
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }

    //
    // Return the pdf
    //
    if( isset($rc['pdf']) ) {
        $rc['pdf']->Output($filename . '.pdf', 'I');
    }

    return array('stat'=>'exit');
}
?>
