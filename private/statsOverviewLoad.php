
<?php
//
// Description
// -----------
// 
// Arguments
// ---------
// ciniki: 
// tnid:            The ID of the current tenant.
// 
// Returns
// ---------
// 
function ciniki_musicfestivals_statsOverviewLoad(&$ciniki, $tnid, $festival) {


    $stats = [
        'num_registrations' => ['label' => 'Total Registrations', 'value' => 0],
        'num_transferring_registrations' => ['label' => 'Pending Transfer', 'value' => 0],
        'num_draft_registrations' => ['label' => 'Draft Registrations', 'value' => 0],
        ];

    if( ($festival['flags']&0x02) == 0x02 ) {
        $stats['live_registrations'] = ['label'=>'Live Registrations', 'value'=>0];
        $stats['virtual_registrations'] = ['label'=>'Virtual Registrations', 'value'=>0];
    }
    elseif( ($festival['flags']&0x10) == 0x10 ) {
        $stats['reg_registrations'] = array('label'=>'Regular Registrations', 'value'=>0);
        $stats['plus_registrations'] = array('label'=>'Plus Registrations', 'value'=>0);
    }

    //
    // Load all the sections
    //
    $strsql = "SELECT sections.id, "
        . "sections.name, "
        . "categories.id AS category_id "
        . "FROM ciniki_musicfestival_sections AS sections "
        . "INNER JOIN ciniki_musicfestival_categories AS categories USE INDEX (festival_id_2) ON ("
            . "sections.id = categories.section_id "
            . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") " 
        . "WHERE sections.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
        . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "ORDER BY sections.sequence, categories.id "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'sections', 'fname'=>'id', 'fields'=>array('id', 'name')),
        array('container'=>'categories', 'fname'=>'category_id', 'fields'=>array('id'=>'category_id')),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1315', 'msg'=>'Unable to load sections', 'err'=>$rc['err']));
    }
    $sections = isset($rc['sections']) ? $rc['sections'] : array();
    $categories = [];
    foreach($sections as $sid => $section) {
        $sections[$sid]['live_reg'] = 0;
        $sections[$sid]['live_fees'] = 0;
        $sections[$sid]['virtual_reg'] = 0;
        $sections[$sid]['virtual_fees'] = 0;
        $sections[$sid]['plus_reg'] = 0;
        $sections[$sid]['plus_fees'] = 0;
        $sections[$sid]['total_reg'] = 0;
        $sections[$sid]['total_fees'] = 0;
        foreach($section['categories'] as $category) {
            $categories[$category['id']] = $section['id'];
        }
    }
    
    //
    // Load the competitors
    //
    $strsql = "SELECT competitors.id, "
        . "competitors.ctype, "
        . "competitors.num_people "
        . "FROM ciniki_musicfestival_competitors AS competitors "
        . "WHERE competitors.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
        . "AND competitors.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'competitors', 'fname'=>'id', 'fields'=>array('id', 'ctype', 'num_people')),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1310', 'msg'=>'Unable to load competitors', 'err'=>$rc['err']));
    }
    $competitors = isset($rc['competitors']) ? $rc['competitors'] : array();

    //
    // Load all the registrations
    //
    $strsql = "SELECT registrations.id, "
        . "registrations.status, "
        . "registrations.participation, "
        . "registrations.class_id, "
        . "registrations.fee, "
        . "registrations.teacher_customer_id, "
        . "registrations.accompanist_customer_id, "
        . "registrations.competitor1_id, "
        . "registrations.competitor2_id, "
        . "registrations.competitor3_id, "
        . "registrations.competitor4_id, "
        . "registrations.competitor5_id, "
        . "registrations.fulltitle1, "
        . "registrations.fulltitle2, "
        . "registrations.fulltitle3, "
        . "registrations.fulltitle4, "
        . "registrations.fulltitle5, "
        . "registrations.fulltitle6, "
        . "registrations.fulltitle7, "
        . "registrations.fulltitle8, "
        . "classes.category_id, "
        . "IFNULL(invoices.status, 0) AS invoice_status, "
        . "IFNULL(transactions.id, 0) AS transaction_id, "
        . "IFNULL(transactions.transaction_type, 0) AS transaction_type, "
        . "IFNULL(transactions.source, 0) AS transaction_source, "
        . "IFNULL(transactions.transaction_fees, 0) AS transaction_fees "
        . "FROM ciniki_musicfestival_registrations AS registrations "
        . "INNER JOIN ciniki_musicfestival_classes AS classes USE INDEX (festival_id_3) ON ("
            . "registrations.class_id = classes.id "
            . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") " 
        . "LEFT JOIN ciniki_sapos_invoices AS invoices ON ("
            . "registrations.invoice_id = invoices.id "
            . "AND invoices.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") "
        . "LEFT JOIN ciniki_sapos_transactions AS transactions ON ("
            . "invoices.id = transactions.invoice_id "
            . "AND transactions.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") "
        . "WHERE registrations.festival_id = '" . ciniki_core_dbQuote($ciniki, $festival['id']) . "' "
        . "AND registrations.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'registrations', 'fname'=>'id', 
            'fields'=>array('id', 'status', 'participation', 'class_id', 'fee', 'teacher_customer_id', 
                'accompanist_customer_id', 'competitor1_id', 'competitor2_id', 'competitor3_id', 
                'competitor4_id', 'competitor5_id', 'fulltitle1', 'fulltitle2', 'fulltitle3', 'fulltitle4', 
                'fulltitle5', 'fulltitle6', 'fulltitle7', 'fulltitle8', 'status',
                'category_id', 'invoice_status', 
                ),
            ),
        array('container'=>'transactions', 'fname'=>'transaction_id', 
            'fields'=>array('id'=>'transaction_id', 'transaction_type', 'transaction_source', 'transaction_fees'),
            ),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1567', 'msg'=>'Unable to load registrations', 'err'=>$rc['err']));
    }
    $registrations = isset($rc['registrations']) ? $rc['registrations'] : array();

    $teacher_ids = [];
    $accompanist_ids = [];
    $competitor_ids = [];
    $group_ids = [];
    $individual_ids = [];
    $num_group_competitors = 0;
    $num_titles = 0;
    $paid_live_fees = 0;
    $paid_virtual_fees = 0;
    $paid_plus_fees = 0;
    $pending_live_fees = 0;
    $pending_virtual_fees = 0;
    $pending_plus_fees = 0;
    $draft_live_fees = 0;
    $draft_virtual_fees = 0;
    $draft_plus_fees = 0;
    $stripe_fees = 0;
    $transaction_ids = [];

    foreach($registrations as $reg) {
        $section_id = 0;
        if( isset($categories[$reg['category_id']]) && isset($sections[$categories[$reg['category_id']]]) ) {
            $section_id = $categories[$reg['category_id']];
        }
        if( $reg['status'] >= 7 ) {
            $stats['num_registrations']['value']++;
        } elseif( $reg['status'] == 6 ) {
            $stats['num_transferring_registrations']['value']++;
        } elseif( $reg['status'] == 5 ) {
            $stats['num_draft_registrations']['value']++;
        }
        if( ($festival['flags']&0x02) == 0x02 ) {
            if( $reg['participation'] == 1 ) {
                $stats['virtual_registrations']['value']++;
                if( $reg['invoice_status'] == 50 ) {
                    $paid_virtual_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['virtual_reg'] ++;
                        $sections[$section_id]['virtual_fees'] += $reg['fee'];
                    }
                } elseif( $reg['invoice_status'] == 42 || $reg['invoice_status'] == 43 ) {
                    $pending_virtual_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['virtual_reg'] ++;
                        $sections[$section_id]['virtual_fees'] += $reg['fee'];
                    }
                } elseif( $reg['status'] <= 6 ) {
                    $draft_virtual_fees += $reg['fee'];
                }
            } else {
                $stats['live_registrations']['value']++;
                if( $reg['invoice_status'] == 50 ) {
                    $paid_live_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['live_reg'] ++;
                        $sections[$section_id]['live_fees'] += $reg['fee'];
                    }
                } elseif( $reg['invoice_status'] == 42 || $reg['invoice_status'] == 43 ) {
                    $pending_live_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['live_reg'] ++;
                        $sections[$section_id]['live_fees'] += $reg['fee'];
                    }
                } elseif( $reg['status'] <= 6 ) {
                    $draft_live_fees += $reg['fee'];
                }
            }
        }
        elseif( ($festival['flags']&0x10) == 0x10 ) {
            if( $reg['participation'] == 2 ) {
                $stats['plus_registrations']['value']++;
                if( $reg['invoice_status'] == 50 ) {
                    $paid_plus_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['plus_reg'] ++;
                        $sections[$section_id]['plus_fees'] += $reg['fee'];
                    }
                } elseif( $reg['invoice_status'] == 42 || $reg['invoice_status'] == 43 ) {
                    $pending_plus_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['plus_reg'] ++;
                        $sections[$section_id]['plus_fees'] += $reg['fee'];
                    }
                } elseif( $reg['status'] <= 6 ) {
                    $draft_plus_fees += $reg['fee'];
                }
            } else {
                $stats['reg_registrations']['value']++;
                if( $reg['invoice_status'] == 50 ) {
                    $paid_live_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['live_reg'] ++;
                        $sections[$section_id]['live_fees'] += $reg['fee'];
                    }
                } elseif( $reg['invoice_status'] == 42 || $reg['invoice_status'] == 43 ) {
                    $pending_live_fees += $reg['fee'];
                    if( $section_id > 0 ) {
                        $sections[$section_id]['live_reg'] ++;
                        $sections[$section_id]['live_fees'] += $reg['fee'];
                    }
                } elseif( $reg['status'] <= 6 ) {
                    $draft_live_fees += $reg['fee'];
                }
            }
        } else {
            if( $reg['invoice_status'] == 50 ) {
                $paid_live_fees += $reg['fee'];
                if( $section_id > 0 ) {
                    $sections[$section_id]['live_reg'] ++;
                    $sections[$section_id]['live_fees'] += $reg['fee'];
                }
            } elseif( $reg['invoice_status'] == 42 || $reg['invoice_status'] == 43 ) {
                $pending_live_fees += $reg['fee'];
                if( $section_id > 0 ) {
                    $sections[$section_id]['live_reg'] ++;
                    $sections[$section_id]['live_fees'] += $reg['fee'];
                }
            } elseif( $reg['status'] == 6 && $reg['invoice_status'] == 0 ) {
                $draft_live_fees += $reg['fee'];
            }
        }
        if( $reg['teacher_customer_id'] > 0 && !in_array($reg['teacher_customer_id'], $teacher_ids) ) {
            $teacher_ids[] = $reg['teacher_customer_id'];
        }
        if( $reg['accompanist_customer_id'] > 0 && !in_array($reg['accompanist_customer_id'], $accompanist_ids) ) {
            $accompanist_ids[] = $reg['accompanist_customer_id'];
        }
        if( $reg['accompanist_customer_id'] > 0 && !in_array($reg['accompanist_customer_id'], $accompanist_ids) ) {
            $accompanist_ids[] = $reg['accompanist_customer_id'];
        }

        for($i = 1; $i <= 5; $i++) {
            if( $reg["competitor{$i}_id"] > 0 && !in_array($reg["competitor{$i}_id"], $competitor_ids) && isset($competitors[$reg["competitor{$i}_id"]]) ) {
                $comp = $competitors[$reg["competitor{$i}_id"]];
                $competitor_ids[] = $comp['id'];
                if( $comp['ctype'] == 50 ) {
                    $group_ids[] = $comp['id'];
                    $num_group_competitors += intval($comp['num_people']);
                } else {
                    $individual_ids[] = $comp['id'];
                }
            }
        }

        for($i = 1; $i <= 8; $i++) {
            if( $reg["fulltitle{$i}"] != '' ) {
                $num_titles++;
            }
        }

        if( isset($reg['transactions']) ) {
            foreach($reg['transactions'] as $transaction) {
                if( $transaction['id'] > 0 && !in_array($transaction['id'], $transaction_ids) ) {
                    $transaction_ids[] = $transaction['id'];
                    if( $transaction['transaction_source'] == 30 ) {
                        $stripe_fees += $transaction['transaction_fees'];
                    }
                }
            }
        }

    }
    
    $stats['num_individuals'] = array('label'=>'Number of Individuals', 'value'=>count($individual_ids));
    $stats['num_groups'] = array('label'=>'Number of Groups', 'value'=>count($group_ids));
    if( $num_group_competitors > 0 ) {
        $stats['num_group_competitors'] = array('label'=>'Number of Group Competitors', 'value'=>$num_group_competitors);
        $stats['total_competitors'] = array('label'=>'Total Number of Competitors', 'value'=>count($individual_ids) + $num_group_competitors);
    }

    $stats['num_teachers'] = array('label'=>'Number of Teachers', 'value'=>count($teacher_ids));
    if( count($accompanist_ids) > 0 ) {
        $stats['num_accompanists'] = array('label'=>'Number of Accompanists', 'value'=>count($accompanist_ids));
    }
    if( $num_titles > 0 ) {
        $stats['num_titles'] = array('label'=>'Number of Titles', 'value'=>$num_titles);
    }
   
    if( ($festival['flags']&0x02) == 0x02 ) {
        $stats['paid_live_fees'] = array('label'=>'Paid Live Fees', 'value'=>($paid_live_fees > 0 ? '$' . number_format($paid_live_fees, 2) : '-'));
        $stats['paid_virtual_fees'] = array('label'=>'Paid Virtual Fees', 'value'=>($paid_virtual_fees > 0 ? '$' . number_format($paid_virtual_fees, 2) : '-'));
        $stats['pending_live_fees'] = array('label'=>'Pending Live Fees', 'value'=>($pending_live_fees > 0 ? '$' . number_format($pending_live_fees, 2) : '-'));
        $stats['pending_virtual_fees'] = array('label'=>'Pending Virtual Fees', 'value'=>($pending_virtual_fees > 0 ? '$' . number_format($pending_virtual_fees, 2) : '-'));
        $stats['draft_live_fees'] = array('label'=>'Draft Live Fees', 'value'=>($draft_live_fees > 0 ? '$' . number_format($draft_live_fees, 2) : '-'));
        $stats['draft_virtual_fees'] = array('label'=>'Draft Virtual Fees', 'value'=>($draft_virtual_fees > 0 ? '$' . number_format($draft_virtual_fees, 2) : '-'));
    }
    elseif( ($festival['flags']&0x10) == 0x10 ) {
        $stats['paid_live_fees'] = array('label'=>'Paid Live Fees', 'value'=>($paid_live_fees > 0 ? '$' . number_format($paid_live_fees, 2) : '-'));
        $stats['paid_plus_fees'] = array('label'=>'Paid Plus Fees', 'value'=>($paid_plus_fees > 0 ? '$' . number_format($paid_plus_fees, 2) : '-'));
        $stats['pending_live_fees'] = array('label'=>'Pending Live Fees', 'value'=>($pending_live_fees > 0 ? '$' . number_format($pending_live_fees, 2) : '-'));
        $stats['pending_plus_fees'] = array('label'=>'Pending Plus Fees', 'value'=>($pending_plus_fees > 0 ? '$' . number_format($pending_plus_fees, 2) : '-'));
        $stats['draft_live_fees'] = array('label'=>'Draft Live Fees', 'value'=>($draft_live_fees > 0 ? '$' . number_format($draft_live_fees, 2) : '-'));
        $stats['draft_plus_fees'] = array('label'=>'Draft Plus Fees', 'value'=>($draft_plus_fees > 0 ? '$' . number_format($draft_plus_fees, 2) : '-'));
    } 
    else {
        $stats['paid_live_fees'] = array('label'=>'Paid Fees', 'value'=>($paid_live_fees > 0 ? '$' . number_format($paid_live_fees, 2) : '-'));
        $stats['pending_live_fees'] = array('label'=>'Pending Fees', 'value'=>($pending_live_fees > 0 ? '$' . number_format($pending_live_fees, 2) : '-'));
        $stats['draft_live_fees'] = array('label'=>'Draft Fees', 'value'=>($draft_live_fees > 0 ? '$' . number_format($draft_live_fees, 2) : '-'));
    }
    if( $stripe_fees > 0 ) {
        $stats['stripe_fees'] = array('label'=>'Stripe Fees', 'value'=>($stripe_fees > 0 ? '$' . number_format($stripe_fees, 2) : '-'));
    }

    foreach($sections as $sid => $section) {
        $sections[$sid]['total_reg'] = $sections[$sid]['live_reg'] + $sections[$sid]['virtual_reg'] + $sections[$sid]['plus_reg'];
        $sections[$sid]['total_fees'] = $sections[$sid]['live_fees'] + $sections[$sid]['virtual_fees'] + $sections[$sid]['plus_fees'];
        foreach(['live', 'virtual', 'plus', 'total'] as $t) {
            if( $sections[$sid]["{$t}_reg"] == 0 ) {
                $sections[$sid]["{$t}_reg"] = '';
            }
            if( $sections[$sid]["{$t}_fees"] > 0 ) {
                $sections[$sid]["{$t}_fees"] = '$' . number_format($sections[$sid]["{$t}_fees"], 2);
            } else {
                $sections[$sid]["{$t}_fees"] = '';
            }
        }
    }
        error_log(print_r($sections,true));

    return array('stat'=>'ok', 'statistics' => $stats, 'sections' => array_values($sections));
}
?>
