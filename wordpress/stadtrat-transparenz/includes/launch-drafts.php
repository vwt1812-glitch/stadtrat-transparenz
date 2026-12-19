<?php
defined('ABSPATH') || exit;

// These are editorial starting points with public council sources. Never
// publish automatically or overwrite edited/deleted drafts.
function stp_prepare_launch_reports() {
    $reports=[
        'haushalt-2027'=>[
            'Haushaltsberatungen 2027: Prioritäten für Nürnberg',
            ['haushalt','bildung','kultur'],
            stp_paragraph('Am 19., 20. und 23. November 2026 hat der Nürnberger Stadtrat über den Haushalt für 2027 beraten. Dabei ging es um die Frage, wie Nürnberg seine finanziellen Handlungsspielräume erhalten und gleichzeitig wichtige kommunale Aufgaben erfüllen kann.').
            stp_paragraph('Für mich sind Bildung, Kultur und eine bezahlbare Mobilität wichtige Prioritäten. Auch bei notwendigen Einsparungen sollte nachvollziehbar sein, welche Angebote und Investitionen betroffen sind und warum eine Entscheidung getroffen wird.').
            stp_paragraph('Die öffentlichen Beratungsunterlagen enthalten die Haushaltsvorlagen, Änderungsanträge und Anfragen. Die konkreten Ergebnisse meiner Anträge und meine Abstimmungen ergänze ich nach Abgleich mit den Beschlussunterlagen.').
            stp_launch_link('Öffentliche Unterlagen der Haushaltsberatungen','https://online-service2.nuernberg.de/buergerinfo/si0056.asp?__ksinr=16077'),
        ],
        'nachtfluglaerm-2026'=>[
            'Nächtlicher Fluglärm: Kernnachtruhe am Flughafen Nürnberg',
            ['mobilitaet','klima'],
            stp_paragraph('Am 16. Dezember 2026 stand im Stadtrat der Schutz vor nächtlichem Fluglärm am Albrecht Dürer Airport Nürnberg auf der Tagesordnung. Dazu wurde auch mein Antrag vom 11. September 2026 (AN/198/2026) beraten.').
            stp_paragraph('Mit dem Antrag fordere ich, dass sich die Stadt für eine verbindliche Kernnachtruhe zwischen 0 und 5 Uhr einsetzt. Ziel ist eine verlässliche Ruhezeit für die Menschen, die vom nächtlichen Flugverkehr betroffen sind.').
            stp_paragraph('Wie der Stadtrat über die unterschiedlichen Vorschläge entschieden hat, ergänze ich nach Abgleich mit dem veröffentlichten Beschluss.').
            stp_launch_link('Tagesordnung und Anträge, TOP 13','https://online-service2.nuernberg.de/buergerinfo/si0056.asp?__ksinr=16079&smcbs=2').
            stp_launch_link('Mein Antrag AN/198/2026','https://online-service2.nuernberg.de/buergerinfo/ag0050.asp?__kagnr=2368'),
        ],
        'kesten-kolleg-2026'=>[
            'Hermann-Kesten-Kolleg: Schulgemeinschaft beteiligen',
            ['bildung','demokratie'],
            stp_paragraph('Mit meinem Antrag AN/261/2026 vom 12. November 2026 beschäftige ich mich mit der Zukunft des Hermann-Kesten-Kollegs und der Beteiligung der Schulgemeinschaft.').
            stp_paragraph('Bei Entscheidungen über Bildungsangebote ist es mir wichtig, dass die Perspektiven der Menschen, die davon betroffen sind, in die Beratungen einfließen. Die nächsten Schritte und den Stand des Antrags ergänze ich nach redaktioneller Prüfung.').
            stp_launch_link('Antrag im Ratsinformationssystem','https://online-service2.nuernberg.de/buergerinfo/ag0050.asp?__kagnr=2431'),
        ],
    ];
    if (!stp_lock()) return new WP_Error('stp_busy','Ein Import läuft bereits.');
    try {
        $count=0;
        foreach ($reports as $key=>[$title,$topics,$content]) {
            $source='launch-draft:'.$key;
            if (stp_find('stp_bericht',$source)) continue;
            $id=stp_insert('stp_bericht',$source,$title,$content,'draft',[]);
            if (is_wp_error($id) || !$id) return is_wp_error($id)?$id:new WP_Error('stp_draft','Entwurf konnte nicht angelegt werden.');
            $ids=[];
            foreach ($topics as $topic) if ($term=get_term_by('slug',$topic,'stp_thema')) $ids[]=(int)$term->term_id;
            if ($ids) wp_set_object_terms($id,$ids,'stp_thema');
            if ($term=get_term_by('slug','bericht','stp_format')) wp_set_object_terms($id,[(int)$term->term_id],'stp_format');
            $count++;
        }
        return $count;
    } finally { delete_option('stp_import_lock'); }
}
function stp_production_privacy_prepare() {
    if (wp_get_environment_type()!=='production') return false;
    $id=stp_launch_page_map()['datenschutz']??0;
    if (!$id || get_post_status($id)!=='draft') return false;
    $old=get_post_field('post_content',$id);
    $placeholder='VOR LIVEGANG: Die tatsächliche Betriebsvariante auswählen und den folgenden Text entsprechend konkretisieren: Variante A – WordPress auf einem eigenen Raspberry Pi; öffentliche HTTPS-Anfragen über einen vServer von IONOS SE, Elgendorfer Straße 57, 56410 Montabaur, und eine verschlüsselte Verbindung zum Pi. Variante B – WordPress und Datenbank unmittelbar auf dem IONOS-vServer. Vertragspartner, Serverstandort, Tunnel- und TLS-Konfiguration, weitere Dienstleister und tatsächliche Empfänger kontrollieren. Für Auftragsverarbeitung die Vereinbarung nach Art. 28 DSGVO abschließen.';
    $new=stp_paragraph('Für den vorgesehenen öffentlichen Betrieb werden WordPress und die Datenbank auf einem eigenen Raspberry Pi betrieben. Öffentliche HTTPS-Anfragen werden über einen vServer von IONOS SE, Elgendorfer Straße 57, 56410 Montabaur, entgegengenommen und über einen verschlüsselten Rückwärtstunnel (SSH) an den Pi weitergeleitet. Die Website verwendet keinen externen CDN-Dienst.').
        stp_paragraph('VOR LIVEGANG: Tatsächliche Inbetriebnahme dieser Konfiguration, Serverstandort, Vertragspartner, Empfänger und gegebenenfalls Auftragsverarbeitung nach Art. 28 DSGVO überprüfen und die Angaben zum Betrieb entsprechend bestätigen oder anpassen.');
    $updated=str_replace(stp_paragraph($placeholder),$new,$old);
    if ($updated===$old) return false;
    return wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$updated]),true);
}
