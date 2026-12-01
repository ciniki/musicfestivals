<?php
//
// Description
// -----------
// This function will process a wng request for the blog module.
//
// Arguments
// ---------
//
// Returns
// -------
//
function ciniki_musicfestivals_wng_approvedTitlesProcess(&$ciniki, $tnid, &$request, $section) {

    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbQuoteIDs');

    if( !isset($ciniki['tenant']['modules']['ciniki.musicfestivals']) ) {
        return array('stat'=>'404', 'err'=>array('code'=>'ciniki.musicfestivals.1182', 'msg'=>"I'm sorry, the page you requested does not exist."));
    }

    $base_url = $request['ssl_domain_base_url'] . $request['page']['path'];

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
    // Make sure a valid section was passed
    //
    if( !isset($section['ref']) || !isset($section['settings']) ) {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1183', 'msg'=>"No festival specified"));
    }
    $s = $section['settings'];
    $blocks = array();
    $js = '';

    if( isset($s['content']) && $s['content'] != '' ) {
        $blocks[] = [
            'type' => 'text',
            'level' => $section['sequence'] == 1 ? 1 : 2,
            'title' => isset($s['title']) ? $s['title'] : '',
            'content' => $s['content'],
            ];
    } elseif( isset($s['title']) && $s['title'] != '' ) {
        $blocks[] = [
            'type' => 'title',
            'level' => $section['sequence'] == 1 ? 1 : 2,
            'title' => $s['title'],
            ];
    }

    $list_ids = [];
    for($i = 1; $i < 100; $i++) {
        if( isset($s["list-id-{$i}"]) && $s["list-id-{$i}"] != '' && $s["list-id-{$i}"] > 0 ) {
            $list_ids[] = $s["list-id-{$i}"];
        }
    }

    if( count($list_ids) == 0 ) {
        $blocks[] = [
            'type' => 'msg',
            'level' => 'error',
            'content' => 'No titles found',
            ];
        return array('stat'=>'ok', 'blocks'=>$blocks);
    }

    //
    // Get the lists and titles 
    //
    $strsql = "SELECT lists.id, "
        . "lists.name, "
        . "lists.permalink, "
        . "lists.flags, "
        . "lists.description, "
        . "lists.col1_field, "
        . "lists.col1_label, "
        . "lists.col2_field, "
        . "lists.col2_label, "
        . "lists.col3_field, "
        . "lists.col3_label, "
        . "lists.col4_field, "
        . "lists.col4_label, "
        . "titles.id AS title_id, "
        . "titles.title, "
        . "titles.musical, "
        . "titles.movements, "
        . "titles.composer, "
        . "titles.source_type "
        . "FROM ciniki_musicfestivals_titlelists AS lists "
        . "INNER JOIN ciniki_musicfestivals_titlelists_titles AS tlt ON ("
            . "lists.id = tlt.list_id "
            . "AND lists.tnid = tlt.tnid "
            . ") "
        . "INNER JOIN ciniki_musicfestivals_titles AS titles ON ("
            . "tlt.title_id = titles.id "
            . "AND tlt.tnid = titles.tnid "
            . ") "
        . "WHERE lists.id IN (" . ciniki_core_dbQuoteIDs($ciniki, $list_ids) . ") "
        . "AND ("
            . "lists.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "OR (lists.flags&0x01) = 0x01 "
            . ") "
        . "ORDER BY lists.id, title, movements, composer "
        . "";
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'lists', 'fname'=>'id', 
            'fields'=>array('id', 'name', 'permalink', 'description',
                'col1_field', 'col1_label',
                'col2_field', 'col2_label',
                'col3_field', 'col3_label',
                'col4_field', 'col4_label',
                ),
            ),
        array('container'=>'titles', 'fname'=>'title_id', 
            'fields'=>array('id'=>'title_id', 'title', 'musical', 'movements', 'composer', 'source_type'),
            ),
        ));
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $lists = isset($rc['lists']) ? $rc['lists'] : array();

    if( count($lists) == 0 ) {
        $blocks[] = [
            'type' => 'msg',
            'level' => 'error',
            'content' => 'No titles found',
            ];
        return array('stat'=>'ok', 'blocks'=>$blocks);
    }

    if( !isset($s['search']) || $s['search'] == 'yes' ) {
        $api_args = [
            'list-ids' => $list_ids,
            'baseurl' => $request['ssl_domain_base_url'] . $request['page']['path'],
            ];
        $blocks[] = [
            'type' => 'livesearch',
            'label' => 'Search',
            'id' => $section['sequence'],
            'api-search-url' => $request['api_url'] . '/ciniki/musicfestivals/titleListSearch',
            'api-args' => $api_args,
            ];

        // OLD search
//        $blocks[] = [
//            'type' => 'tablefilter',
//            'selector' => '.musicfestivals-approved-titles tbody > tr',
//            'callback' => 'showAllLists',
//            ];

    }

    //
    // Display the lists in the order they specified
    //
    $buttons = [];
    $list_blocks = [];
    for($i = 1; $i < 100; $i++) {
        if( isset($s["list-id-{$i}"]) && $s["list-id-{$i}"] != '' && $s["list-id-{$i}"] > 0 
            && isset($lists[$s["list-id-{$i}"]]) 
            ) {
            $list = $lists[$s["list-id-{$i}"]];
            $columns = [];
            for($j = 1; $j < 5; $j++) {
                if( in_array($list["col{$j}_field"], ['title', 'musical', 'movements', 'composer', 'source_type']) ) {
                    $columns[] = [
                        'label' => $list["col{$j}_label"],
                        'field' => $list["col{$j}_field"],
                        ];
                }
            }
            if( count($columns) > 0 ) {
                // Sort based on columns specified
                uasort($list['titles'], function($a, $b) use ($list) {
                    for($j = 1; $j < 5; $j++) {
                        if( in_array($list["col{$j}_field"], ['title', 'movements', 'composer', 'source_type']) ) {
                            if( $a[$list["col{$j}_field"]] != $b[$list["col{$j}_field"]] ) {
                                return strnatcasecmp($a[$list["col{$j}_field"]], $b[$list["col{$j}_field"]]);
                            }
                        }
                    }
                    });
                $buttons[] = [
                    'title' => $list['name'],
                    'permalink' => $list['permalink'],
                    'js' => "openList(\"{$list['permalink']}\");",
                    ];
                if( isset($s['download-lists']) && $s['download-lists'] == 'yes' ) {
                    if( isset($request['uri_split'][($request['cur_uri_pos']+1)])
                        && $request['uri_split'][($request['cur_uri_pos']+1)] == $list['permalink'] . '.pdf'
                        ) {
                        ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'templates', 'approvedTitlesPDF');
                        $rc = ciniki_musicfestivals_templates_approvedTitlesPDF($ciniki, $tnid, [
                            'list' => $list,
                            'download' => 'I',
                            ]);
                        if( $rc['stat'] != 'ok' && $rc['stat'] != 'exit' ) {
                            $blocks[] = [
                                'type' => 'msg',
                                'level' => 'error',
                                'content' => 'Unable to generate PDF',
                                ];
                            return array('stat'=>'ok', 'blocks'=>$blocks);
                        } 
                        return array('stat'=>'exit');
                    }
                    $list['description'] .= "<p><a target='_blank' class='button' href='{$base_url}/{$list['permalink']}.pdf'>Download PDF</a></p>";
                }

                $list_blocks[] = [
                    'type' => 'table',
                    'id' => $list['permalink'],
                    'class' => 'musicfestivals-approved-titles' . (count($lists) == 1 ? '' : ' hidden'),
                    'title' => $list['name'],
                    'content' => $list['description'],
                    'headers' => 'yes',
                    'columns' => $columns,
                    'rows' => $list['titles'],
                    ];
            }
        }
    }
    if( count($buttons) > 1 ) {
        $items = '';
        foreach($buttons as $button) {
            $items .= ($items != '' ? ', ' : '') . '"' . $button['permalink'] . '"';
        }
        $js .= "const lists=[{$items}];"
            . "openList = function(l) {"
                . "for(var i in lists) {"
                    . "var e=C.gE(lists[i]).parentNode.parentNode;"
                    . "if(l==lists[i]){"
                        . "C.rC(e,'hidden');"
                    . "}else{"
                        . "C.aC(e,'hidden');"
                    . "}"
                . "} "
            . '};';
//            . 'showAllLists = function(v) {'
//                . "for(var i in lists) {"
//                    . "var e=C.gE(lists[i]).parentNode.parentNode;"
//                    . "if(v!=''){"
//                        . "C.rC(e,'hidden');"
//                    . "}else{"
//                        . "C.aC(e,'hidden');"
//                    . "}"
//                . "}"
//            . '};';
        $blocks[] = [
            'type' => 'buttons',
            'class' => 'aligncenter',
            'items' => $buttons,
            ];

    } else {
        $js .= "showAllLists = function(v) {};";
    }
    if( count($list_blocks) > 0 ) {
        foreach($list_blocks as $block) {
            if( $js != '' ) {
                $block['js'] = $js;
                $js = '';
            }
            $blocks[] = $block;
        }
    }

    return array('stat'=>'ok', 'blocks'=>$blocks);
}
?>
