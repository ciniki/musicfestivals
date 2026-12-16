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
function ciniki_musicfestivals_wng_accountMemberRecommendationsProcess(&$ciniki, $tnid, &$request, $args) {

    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQuoteIDs');
    ciniki_core_loadMethod($ciniki, 'ciniki', 'wng', 'private', 'videoProcess');

    //
    // Load maps
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'maps');
    $rc = ciniki_musicfestivals_maps($ciniki);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $maps = $rc['maps'];

    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'festivalMaps');
    $rc = ciniki_musicfestivals_festivalMaps($ciniki, $tnid, $args['festival']['id']);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $provincials_maps = $rc['maps'];

    //
    // Load the tenant settings
    //
    ciniki_core_loadMethod($ciniki, 'ciniki', 'tenants', 'private', 'intlSettings');
    $rc = ciniki_tenants_intlSettings($ciniki, $tnid);
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $intl_timezone = $rc['settings']['intl-default-timezone'];
    
    $blocks = array();

    $settings = isset($request['site']['settings']) ? $request['site']['settings'] : array();
    $base_url = $request['ssl_domain_base_url'] . '/account/musicfestival/members';
    $display = 'list';

    if( isset($_POST['submit']) && $_POST['submit'] == 'Back' ) {
        header("Location: {$request['ssl_domain_base_url']}/account/musicfestival/members");
        return array('stat'=>'exit');
    }

    if( !isset($args['member']['id']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.753', 'msg'=>'No member specified'));
    }
    if( !isset($args['festival']['id']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.754', 'msg'=>'No festival specified'));
    }

    //
    // Load the list of recommendations for the member festival
    //
    $strsql = "SELECT entries.id, "
        . "CONCAT_WS(' - ', classes.code, classes.name) AS class, "
        . "entries.position, "
        . "entries.position AS position_text, "
        . "entries.name, "
        . "entries.mark, "
        . "entries.status, "
        . "entries.status AS status_text, "
        . "entries.dt_invite_sent, "
        . "recommendations.adjudicator_name, "
        . "IFNULL(registrations.status, '') AS reg_status, "
        . "IFNULL(registrations.status, '') AS reg_status_text "
        . "FROM ciniki_musicfestival_recommendations AS recommendations "
        . "INNER JOIN ciniki_musicfestival_recommendation_entries AS entries ON ("
            . "recommendations.id = entries.recommendation_id "
            . "AND entries.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") "
        . "INNER JOIN ciniki_musicfestival_classes AS classes ON ("
            . "entries.class_id = classes.id "
            . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") "
        . "LEFT JOIN ciniki_musicfestival_registrations AS registrations ON ("
            . "entries.provincials_reg_id = registrations.id "
            . "AND registrations.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . ") "
        . "WHERE recommendations.member_id = '" . ciniki_core_dbQuote($ciniki, $args['member']['id']) . "' "
        . "AND recommendations.festival_id = '" . ciniki_core_dbQuote($ciniki, $args['festival']['id']) . "' "
        . "AND recommendations.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
        . "ORDER BY classes.code, classes.name, entries.position, entries.name "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryArrayTree');
    $rc = ciniki_core_dbHashQueryArrayTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'recommendations', 'fname'=>'id', 
            'fields'=>array( 'id', 'class', 'position', 'position_text', 'name', 'status', 'status_text', 
                'reg_status', 'reg_status_text', 'date_invited'=>'dt_invite_sent',
                'mark', 'adjudicator_name'),
            'utctotz'=>array(
                'date_invited' => array('timezone'=>$intl_timezone, 'format'=>'M j - g:i A'),
                ),
            'maps'=>array(
                'position_text'=>$maps['recommendationentry']['position_shortname'],
                'status_text'=>$maps['recommendationentry']['status'],
                'reg_status_text'=>$provincials_maps['registration']['status'],
                ),
            ),
        ));
    if( $rc['stat'] != 'ok' ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.984', 'msg'=>'Unable to load recommendations', 'err'=>$rc['err']));
    }
    $recommendations = isset($rc['recommendations']) ? $rc['recommendations'] : array();
    foreach($recommendations AS $rid => $rec) {
//        if( $rec['position'] > 100 && $rec['position'] < 600 ) {
//            $recommendations[$rid]['status_text'] .= ' - Alternate';
//        }
    }

    //
    // Setup background row colours
    //
    foreach($recommendations as $rid => $recommendation) {
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'recommendationEntryStatusColour');
        $rc = ciniki_musicfestivals_recommendationEntryStatusColour($ciniki, $tnid, $recommendation);
        if( $rc['stat'] != 'ok' ) {
            return $rc;
        }
        $recommendations[$rid]['cssclass'] = $rc['colour'];

        if( $recommendation['status'] == 35 ) {
            $recommendations[$rid]['status_text'] .= ' - ' . $recommendation['date_invited'];
        } elseif( $recommendation['status'] == 50 && $recommendation['reg_status_text'] != '' ) {
            $recommendations[$rid]['status_text'] .= ' - ' . $recommendation['reg_status_text'];
        } 

/*        $recommendations[$rid]['cssclass'] = 'statuswhite';
        if( $recommendation['status'] == 10 ) {
            if( preg_match("/Alt/", $recommendation['position']) ) {
                $recommendations[$rid]['cssclass'] = 'statusyellow';
            }
        } elseif( $recommendation['status'] == 30 ) {
            $recommendations[$rid]['cssclass'] = 'statusorange';
        } elseif( $recommendation['status'] == 50 ) {
            $recommendations[$rid]['cssclass'] = 'statusgreen';
        } elseif( $recommendation['status'] == 70 ) {
            $recommendations[$rid]['cssclass'] = 'statusred';
        } elseif( $recommendation['status'] == 80 ) {
            $recommendations[$rid]['cssclass'] = 'statuspurple';
        } elseif( $recommendation['status'] == 90 ) {
            $recommendations[$rid]['cssclass'] = 'statusgrey';
        } */
    }

    $blocks[] = array(
        'type' => 'title',
        'level' => 2,
        'title' => $args['member']['name'] . ' - ' . $args['festival']['name'] . ' - Recommendations',
        );

    if( count($recommendations) > 0 ) {
        $blocks[] = array(
            'type' => 'buttons',
            'class' => 'aligncenter',
            'items' => array(   
                array('text' => 'Download Excel', 'target' => '_blank', 'url' => "{$base_url}/recommendations/{$request['uri_split'][4]}/{$request['uri_split'][5]}/recommendations.xls"),
                array('text' => 'Download PDF', 'target' => '_blank', 'url' => "{$base_url}/recommendations/{$request['uri_split'][4]}/{$request['uri_split'][5]}/recommendations.pdf"),
                ),
            );
    }

    if( isset($request['uri_split'][6]) && $request['uri_split'][6] == 'recommendations.xls' ) {
        //
        // Generate XLS of recommendations
        //
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsExcel');
        $rc = ciniki_musicfestivals_templates_memberRecommendationsExcel($ciniki, $tnid, [
            'festival_id' => $args['festival']['id'],
            'member_id' => $args['member']['id'],
            'recommendations' => $recommendations,
            ]);
        if( $rc['stat'] != 'ok' ) {
            error_log('ERR: Unable to generate local festival recommendations excel');
            $blocks[] = array(
                'type' => 'msg', 
                'level' => 'error',
                'content' => 'Unable to create Excel file, please contact us for help.',
                );
            return array('stat'=>'ok', 'blocks'=>$blocks);
        }

        //
        // Output the excel file
        //
        $filename = "{$args['member']['name']} - {$args['festival']['name']} - Recommendations";
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $filename . '.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($rc['excel'], 'Excel5');
        $objWriter->save('php://output');

        return array('stat'=>'exit');
    }
    elseif( isset($request['uri_split'][6]) && $request['uri_split'][6] == 'recommendations.pdf' ) {
        //
        // Generate PDF of recommendations
        //
        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'memberRecommendationsPDF');
        $rc = ciniki_musicfestivals_templates_memberRecommendationsPDF($ciniki, $tnid, [
            'festival_id' => $args['festival']['id'],
            'title' => $args['member']['name'],
            'subtitle' => $args['festival']['name'] . ' - Recommendations',
            'recommendations' => $recommendations,
            ]);
        if( $rc['stat'] != 'ok' ) {
            error_log('ERR: Unable to generate local festival recommendations pdf');
            $blocks[] = array(
                'type' => 'msg', 
                'level' => 'error',
                'content' => 'Unable to create PDF file, please contact us for help.',
                );
            return array('stat'=>'ok', 'blocks'=>$blocks);
        }

        //
        // Output the pdf file
        //
        $filename = "{$args['member']['name']} - {$args['festival']['name']} - Recommendations";
        header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
        header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('Content-Type: application/pdf');
        header('Cache-Control: max-age=0');

        $rc['pdf']->Output($filename . '.pdf', 'I');
        return array('stat'=>'exit');
    }

    $blocks[] = array(
        'type' => 'table',
        'headers' => 'yes',
        'class' => 'fold-at-50',
        'columns' => array(
            array('label'=>'Class', 'fold-label'=>'Class: ', 'field'=>'class'),
            array('label'=>'Position', 'fold-label'=>'Position: ', 'field'=>'position_text'),
            array('label'=>'Competitor', 'field'=>'name'),
            array('label'=>'Mark', 'fold-label'=>'Mark: ', 'field'=>'mark'),
            array('label'=>'Status', 'field'=>'status_text'),
            array('label'=>'Adjudicator', 'fold-label'=>'Adjudicator: ', 'field'=>'adjudicator_name'),
            ),
        'rows' => $recommendations,
        );

    return array('stat'=>'ok', 'blocks'=>$blocks);
}
?>
