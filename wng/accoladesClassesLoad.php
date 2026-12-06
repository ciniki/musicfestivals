<?php
//
// Description
// -----------
// Load and process the classes for accolades.
// 
// Arguments
// ---------
// ciniki: 
// tnid:            The ID of the current tenant.
// 
// Returns
// ---------
// 
function ciniki_musicfestivals_wng_accoladesClassesLoad(&$ciniki, $tnid, $request, $args) {



    if( isset($args['accolade_id']) ) {
        $strsql = "SELECT tc.accolade_id, "
            . "classes.id AS class_id, "
            . "classes.code AS class_code, "
            . "classes.name AS class_name, "
            . "categories.name AS category_name, "
            . "categories.permalink AS category_permalink, "
            . "categories.groupname AS category_groupname, "
            . "sections.name AS section_name, "
            . "sections.permalink AS section_permalink, "
            . "sections.festival_id, "
            . "wngsections.settings AS wngsectionsettings, "
            . "wngpages.id AS page_id "
            . "FROM ciniki_musicfestival_accolade_classes AS tc "
            . "INNER JOIN ciniki_musicfestival_classes AS classes ON ("
                . "tc.class_id = classes.id "
                . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_categories AS categories ON ("
                . "classes.category_id = categories.id "
                . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_sections AS sections ON ("
                . "categories.section_id = sections.id "
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            // sections and pages must be visible for class list to show
            . "INNER JOIN ciniki_wng_sections AS wngsections ON ("
                . "wngsections.ref = 'ciniki.musicfestivals.syllabus' "
                . "AND wngsections.settings like CONCAT('%\"syllabus-id\":\"', sections.syllabus_id, '\"%') "
                . "AND (wngsections.flags&0x10) = 0 " // Visible
                . "AND wngsections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_wng_pages AS wngpages ON ("
                . "wngsections.page_id = wngpages.id "
                . "AND (wngpages.flags&0x01) = 1 " // Visible
                . "AND wngpages.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "WHERE tc.accolade_id = '" . ciniki_core_dbQuote($ciniki, $args['accolade_id']) . "' "
            . "AND tc.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "ORDER BY tc.accolade_id, sections.sequence, section_name, categories.sequence, category_name, "
                . "classes.sequence, class_name, class_code "
            . "";
    } elseif( isset($args['subcategory_id']) ) {
        $strsql = "SELECT accolades.id AS accolade_id, "
            . "classes.id AS class_id, "
            . "classes.code AS class_code, "
            . "classes.name AS class_name, "
            . "categories.name AS category_name, "
            . "categories.permalink AS category_permalink, "
            . "categories.groupname AS category_groupname, "
            . "sections.name AS section_name, "
            . "sections.permalink AS section_permalink, "
            . "sections.festival_id, "
            . "wngsections.settings AS wngsectionsettings, "
            . "wngpages.id AS page_id "
            . "FROM ciniki_musicfestival_accolades AS accolades "
            . "INNER JOIN ciniki_musicfestival_accolade_classes AS tc ON ("
                . "accolades.id = tc.accolade_id "
                . "AND tc.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_classes AS classes ON ("
                . "tc.class_id = classes.id "
                . "AND classes.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_categories AS categories ON ("
                . "classes.category_id = categories.id "
                . "AND categories.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_musicfestival_sections AS sections ON ("
                . "categories.section_id = sections.id "
                . "AND sections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            // sections and pages must be visible for class list to show
            . "INNER JOIN ciniki_wng_sections AS wngsections ON ("
                . "wngsections.ref = 'ciniki.musicfestivals.syllabus' "
                . "AND wngsections.settings like CONCAT('%\"syllabus-id\":\"', sections.syllabus_id, '\"%') "
                . "AND (wngsections.flags&0x10) = 0 " // Visible
                . "AND wngsections.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "INNER JOIN ciniki_wng_pages AS wngpages ON ("
                . "wngsections.page_id = wngpages.id "
                . "AND (wngpages.flags&0x01) = 1 " // Visible
                . "AND wngpages.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
                . ") "
            . "WHERE accolades.subcategory_id = '" . ciniki_core_dbQuote($ciniki, $args['subcategory_id']) . "' "
            . "AND accolades.tnid = '" . ciniki_core_dbQuote($ciniki, $tnid) . "' "
            . "ORDER BY accolades.id, sections.sequence, section_name, categories.sequence, category_name, "
                . "classes.sequence, class_name, class_code "
            . "";

    } else {
        return array('stat'=>'fail', 'err'=>array('code'=>'ciniki.musicfestivals.1759', 'msg'=>'None found'));
    }
    ciniki_core_loadMethod($ciniki, 'ciniki', 'core', 'private', 'dbHashQueryIDTree');
    $rc = ciniki_core_dbHashQueryIDTree($ciniki, $strsql, 'ciniki.musicfestivals', array(
        array('container'=>'accolades', 'fname'=>'accolade_id', 'fields'=>array('id'=>'accolade_id')),
        array('container'=>'classes', 'fname'=>'class_id', 
            'fields'=>array('id'=>'class_id', 'class_code', 'class_name', 
                'category_name', 'category_permalink', 'category_groupname', 
                'section_name', 'section_permalink',
                'wngsectionsettings', 'page_id', 'festival_id',
                )),
        ));
    if( $rc['stat'] != 'ok' ) {
        return $rc;
    }
    $accolades = isset($rc['accolades']) ? $rc['accolades'] : array();
    ciniki_core_loadMethod($ciniki, 'ciniki', 'musicfestivals', 'private', 'classNameFormat');
    foreach($accolades as $aid => $accolade) {
        if( !isset($accolade['classes']) ) {
            continue;
        }
        foreach($accolade['classes'] as $cid => $class) {
            $rc = ciniki_musicfestivals_classNameFormat($ciniki, $tnid, [
                'format' => isset($args['class-format']) ? $args['class-format'] : 'code-section-category-class',
                'section' => $class['section_name'],
                'category' => $class['category_name'],
                'code' => $class['class_code'],
                'name' => $class['class_name'],
                ]);
            $accolades[$aid]['classes'][$cid]['class_name'] = $rc['name'];
            $accolades[$aid]['classes'][$cid]['buttons'] = '';
            if( isset($class['wngsectionsettings']) && $class['wngsectionsettings'] != '' 
                && isset($request['site']['pages'][$class['page_id']])
                ) {
                $settings = json_decode($class['wngsectionsettings'], true);
                if( isset($settings['layout']) && $settings['layout'] != '' ) {
                    if( $settings['layout'] == 'groups' ) {
                        $groupname = ciniki_core_makePermalink($ciniki, $class['category_groupname']);
                        $accolades[$aid]['classes'][$cid]['link'] = "<a class='link' href='{$request['ssl_domain_base_url']}"
                            . "{$request['site']['pages'][$class['page_id']]['path']}"
                            . "/{$class['section_permalink']}/{$groupname}#{$class['category_permalink']}'>"
                            . $accolades[$aid]['classes'][$cid]['class_name']
                            . "</a>";
                        $accolades[$aid]['classes'][$cid]['buttons'] .= "<a class='button' href='{$request['ssl_domain_base_url']}"
                            . "{$request['site']['pages'][$class['page_id']]['path']}"
                            . "/{$class['section_permalink']}/{$groupname}#{$class['category_permalink']}'>"
                            . "View"
                            . "</a>";
                    } else {
                        $accolades[$aid]['classes'][$cid]['link'] = "<a class='link' href='{$request['ssl_domain_base_url']}"
                            . "{$request['site']['pages'][$class['page_id']]['path']}"
                            . "/{$class['section_permalink']}#{$class['category_permalink']}'>"
                            . $accolades[$aid]['classes'][$cid]['class_name']
                            . "</a>";
                        $accolades[$aid]['classes'][$cid]['buttons'] .= "<a class='button' href='{$request['ssl_domain_base_url']}"
                            . "{$request['site']['pages'][$class['page_id']]['path']}"
                            . "/{$class['section_permalink']}#{$class['category_permalink']}'>"
                            . "View"
                            . "</a>";
                    }
                }
            }
        }
    }

    return array('stat'=>'ok', 'accolades'=>$accolades);
}
?>
