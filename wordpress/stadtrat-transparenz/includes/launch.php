<?php
defined('ABSPATH') || exit;

// Editable native WordPress pages. No legal template is silently published.
function stp_launch_specs() {
    return [
        'impressum'=>['Impressum','impressum'],
        'datenschutz'=>['Datenschutzerklärung','datenschutz'],
        'stellen'=>['Stellenausschreibung','stellen'],
    ];
}
function stp_launch_page_map() {
    $map=get_option('stp_launch_pages',[]);
    return is_array($map)?array_intersect_key(array_map('intval',$map),stp_launch_specs()):[];
}
function stp_launch_page_key($id) {
    $key=array_search((int)$id,stp_launch_page_map(),true);
    return $key===false?'':$key;
}
function stp_launch_link($label,$url) {
    return '<!-- wp:paragraph --><p><a href="'.esc_url($url).'">'.esc_html($label).'</a></p><!-- /wp:paragraph -->'."\n";
}
function stp_launch_lines($lines) {
    return '<!-- wp:paragraph --><p>'.implode('<br>',array_map('esc_html',$lines)).'</p><!-- /wp:paragraph -->'."\n";
}
function stp_launch_email() {
    return stp_launch_link('lukas.kueffner@stadt.nuernberg.de','mailto:lukas.kueffner@stadt.nuernberg.de');
}
function stp_launch_contact() {
    return stp_launch_contact_with_role('Stadtratsmitglied für PIRATEN & Humanisten e.V.');
}
function stp_launch_contact_171() {
    return stp_launch_contact_with_role('Ehrenamtlicher Stadtrat der Stadt Nürnberg für PIRATEN & Humanisten e.V.');
}
function stp_launch_contact_with_role($role) {
    return stp_launch_lines(['Lukas Küffner',$role]).
        stp_launch_lines(['Interne Ausschussgemeinschaft – Bunte AG','Stadtrat Nürnberg','z. Hd. Lukas Küffner','Theresienstraße 5','90403 Nürnberg']).
        stp_launch_email().stp_launch_link('Telefon: 01567 8363792','tel:+4915678363792');
}
// Exact 1.7.0 blocks, used only to update untouched portions of already prepared drafts.
function stp_launch_contact_170() {
    return stp_launch_lines(['Lukas Küffner','Ehrenamtlicher Stadtrat der Stadt Nürnberg für PIRATEN & Humanisten e.V.','Theresienstraße 5','90403 Nürnberg']).
        stp_launch_email().stp_launch_link('Telefon: 01567 8363792','tel:+4915678363792');
}
function stp_launch_billing_170() {
    return stp_heading('Rechnungsanschrift für Mandatsangelegenheiten',2).
        stp_paragraph('Für zuvor abgestimmte und beauftragte Lieferungen oder Leistungen für meine Stadtratsarbeit bitte folgende Rechnungsanschrift verwenden:').
        stp_launch_lines(['Interne Ausschussgemeinschaft – Bunte AG','Stadtrat Nürnberg','z. Hd. Lukas Küffner','Theresienstraße 5','90403 Nürnberg']).
        stp_paragraph('Die interne Ausschussgemeinschaft dient der Organisation der Stadtratsarbeit. Die Abrechnung erfolgt getrennt von Vereinsangelegenheiten über die hierfür vorgesehenen mandatsbezogenen Mittel; es handelt sich nicht um das Budget des Vereins. Die Anschrift begründet keine Bestellung, keine allgemeine Vertretungsmacht für die Stadt oder die Ausschussgemeinschaft und keine automatische Kostenübernahme. Bitte bei Unklarheiten vor der Auftragserteilung mit mir abstimmen.');
}
function stp_launch_migrate_address() {
    if (get_option('stp_launch_address_172')) return true;
    $map=stp_launch_page_map();
    if (!$map) return true;
    foreach (['impressum','datenschutz'] as $key) {
        $id=$map[$key]??0;
        if (!$id || get_post_type($id)!=='page' || get_post_status($id)!=='draft' || get_post_field('post_password',$id)) continue;
        $old=get_post_field('post_content',$id);
        if (substr_count($old,stp_launch_contact_171())===1) {
            $new=str_replace(stp_launch_contact_171(),stp_launch_contact(),$old);
        } elseif (substr_count($old,stp_launch_contact_170())===1) {
            // Don't remove or duplicate a separately edited billing section.
            if ($key==='impressum' && substr_count($old,stp_launch_billing_170())!==1) continue;
            $new=str_replace(stp_launch_contact_170(),stp_launch_contact(),$old);
            if ($key==='impressum') $new=str_replace(stp_launch_billing_170(),'',$new);
        } else continue;
        $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$new]),true);
        if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_address','Anschrift konnte nicht aktualisiert werden.');
    }
    update_option('stp_launch_address_172',true,false);
    return true;
}
function stp_launch_maybe_migrate_address() {
    if (current_user_can('manage_options')) stp_launch_migrate_address();
}
function stp_imprint_blocks_180() {
    return stp_heading('Anbieter und inhaltlich Verantwortlicher',2).
        stp_paragraph('Angaben nach § 18 Abs. 1 und 2 Medienstaatsvertrag (MStV); ergänzend die Kontaktangaben im Sinne des § 5 Digitale-Dienste-Gesetz (DDG).').
        stp_launch_contact().
        stp_paragraph('Für die journalistisch-redaktionellen Inhalte dieser Website verantwortlich: Lukas Küffner, Anschrift wie oben.').
        stp_heading('Persönliche Mandatswebsite',2).
        stp_paragraph('Dieses Angebot dokumentiert meine Tätigkeit als ehrenamtliches Mitglied des Nürnberger Stadtrats. Ich betreibe es in eigener Verantwortung. Es handelt sich weder um den offiziellen Internetauftritt der Stadt Nürnberg noch um die Website des Vereins PIRATEN & Humanisten e.V. Die Bezeichnung meiner politischen Zugehörigkeit macht den Verein nicht zum Anbieter.').
        stp_heading('Transparenz der Finanzierung',2).
        stp_paragraph('Die Stadt stellt den Zusammenschlüssen von Stadtratsmitgliedern Mittel für ihre Geschäftsbedürfnisse bereit. Die Beschlussvorlage OBM/010/2026 zur Stadtratssitzung vom 17. Juni 2026 sieht einen jährlichen Verwendungsnachweis, die Einsicht in Belege durch die zuständigen städtischen Stellen und die Aufbewahrung nach § 69 KommHV-Doppik vor. Das mandatsbezogene Budget wird unabhängig von der Vereinsfinanzierung geführt.').
        stp_launch_link('Ratsinformationssystem: Vorlage OBM/010/2026','https://online-service2.nuernberg.de/buergerinfo/vo0050.asp?__kvonr=30141').
        stp_paragraph('Die öffentliche Ausgabenübersicht dieser Website ist eine redaktionelle Transparenzleistung und ersetzt nicht den formellen Verwendungsnachweis.').
        stp_heading('Inhalte und externe Verweise',2).
        stp_paragraph('Eigene Inhalte werden mit Sorgfalt erstellt. Verweise auf das Ratsinformationssystem oder andere Websites erleichtern den Zugang zu weiteren Informationen. Für die Inhalte fremder Websites sind deren jeweilige Anbieter verantwortlich. Hinweise auf Fehler oder Rechtsverletzungen nehme ich gerne entgegen.');
}
function stp_privacy_blocks_180() {
    return stp_paragraph('Diese Datenschutzerklärung beschreibt die Verarbeitung personenbezogener Daten beim Besuch meiner persönlichen Mandatswebsite und bei der Kontaktaufnahme mit mir, einschließlich Bewerbungen für mein Stadtratsbüro. Sie gilt nicht für die eigenständigen Websites der Stadt Nürnberg oder von PIRATEN & Humanisten e.V.').
        stp_heading('1. Verantwortlicher und Kontakt',2).stp_launch_contact().
        stp_paragraph('VOR LIVEGANG: Die datenschutzrechtliche Einordnung des eigenständig betriebenen Mandatsangebots und der Nutzung des städtischen E-Mail-Systems mit dem behördlichen Datenschutzbeauftragten klären. Soweit ein Datenschutzbeauftragter für diese Verarbeitung zuständig oder vorgeschrieben ist, seine Kontaktdaten ergänzen.').
        stp_heading('2. Domain, Hosting und technische Bereitstellung',2).
        stp_paragraph('Die Domain lukas.kueffners.de wird über STRATO GmbH, Otto-Ostrowski-Straße 7, 10249 Berlin, verwaltet; STRATO stellt die DNS-Dienste bereit. Bei der Namensauflösung können technische Angaben wie die IP-Adresse des anfragenden DNS-Resolvers und der abgefragte Domainname verarbeitet werden.').
        stp_launch_link('Datenschutzhinweise von STRATO','https://www.strato.de/datenschutz/').
        stp_paragraph('VOR LIVEGANG: Die tatsächliche Betriebsvariante auswählen und den folgenden Text entsprechend konkretisieren: Variante A – WordPress auf einem eigenen Raspberry Pi; öffentliche HTTPS-Anfragen über einen vServer von IONOS SE, Elgendorfer Straße 57, 56410 Montabaur, und eine verschlüsselte Verbindung zum Pi. Variante B – WordPress und Datenbank unmittelbar auf dem IONOS-vServer. Vertragspartner, Serverstandort, Tunnel- und TLS-Konfiguration, weitere Dienstleister und tatsächliche Empfänger kontrollieren. Für Auftragsverarbeitung die Vereinbarung nach Art. 28 DSGVO abschließen.').
        stp_launch_link('IONOS: Hinweise zum Anbieter','https://www.ionos.de/impressum').
        stp_paragraph('Bei der Verbindung werden technisch notwendige Informationen verarbeitet: IP-Adresse, Zeitpunkt, angeforderte Ressource, HTTP-Status und übermittelte Datenmenge; abhängig von der Serverkonfiguration auch Angaben zum Browser, Betriebssystem und zur Herkunftsseite. Zwecke sind die Bereitstellung des Angebots, Fehleranalyse und Schutz vor missbräuchlichen Zugriffen. Rechtsgrundlage für den eigenverantwortlichen Websitebetrieb ist Art. 6 Abs. 1 Buchst. f DSGVO (Interesse an einem funktionsfähigen, sicheren Informationsangebot). Soweit Verarbeitung als öffentliche Stelle in Wahrnehmung einer öffentlichen Aufgabe erfolgt, ist stattdessen die einschlägige Rechtsgrundlage nach Art. 6 Abs. 1 Buchst. e und Abs. 3 DSGVO zu prüfen.').
        stp_paragraph('VOR LIVEGANG: Tatsächliche Protokollierung für IONOS-Proxy, Tunnel, Pi bzw. Webserver und etwaige Containerlogs prüfen. Vorgeschlagene Regel: reguläre Zugriffs- und Fehlerprotokolle spätestens nach sieben Tagen löschen oder nicht rückführbar anonymisieren; bei einem konkreten Sicherheitsvorfall erforderliche Auszüge bis zu dessen Bearbeitung gesondert speichern. Anfrageparameter nach Möglichkeit nicht protokollieren (insbesondere Suchbegriffe). Backup-Speicherort und Löschzyklus sowie tatsächliche Übermittlungen in Drittländer und gegebenenfalls Garantien nach Art. 44 ff. DSGVO ergänzen.').
        stp_heading('3. WordPress, Cookies und externe Inhalte',2).
        stp_paragraph('Die Mandatswebsite verwendet WordPress. Das Mandatsplugin enthält kein Besuchertracking, keine Werbe- oder Analysefunktionen, keine Newsletter-Anmeldung, kein öffentliches Kontakt- oder Bewerbungsformular und keine Social-Media-Plugins. Eigene Gestaltung, Schriften und Bilder werden lokal bereitgestellt. Öffentliches Lesen ist ohne Nutzerkonto möglich.').
        stp_paragraph('Für die redaktionelle Anmeldung können technisch erforderliche Cookies zur Anmeldung, Sitzungsverwaltung und Sicherheit gesetzt werden. Bei passwortgeschützten Inhalten kann WordPress zudem ein erforderliches Cookie setzen. Hierfür gilt § 25 Abs. 2 Nr. 2 TDDDG; soweit personenbezogene Daten verarbeitet werden, Art. 6 Abs. 1 Buchst. f DSGVO für Betrieb und Zugriffssicherheit bzw. die für den konkreten Verwaltungsvorgang einschlägige Rechtsgrundlage.').
        stp_paragraph('VOR LIVEGANG: Aktive Plugins, Theme, Server- oder Proxy-Cookies und alle tatsächlich geladenen Ressourcen als nicht angemeldete Person prüfen. Bei zusätzlichen einwilligungspflichtigen Diensten vor deren Aktivierung wirksames Opt-in und entsprechende Datenschutzhinweise ergänzen. Für Redaktion und Passwortschutz tatsächliche Cookie-Laufzeiten prüfen.').
        stp_paragraph('Links etwa zum Ratsinformationssystem, GitHub und zu sozialen Netzwerken führen auf die jeweiligen fremden Angebote. Durch das Anklicken wird eine Verbindung zum externen Anbieter hergestellt; dessen Datenschutzbestimmungen gelten dort. Normale Einbettungsblöcke werden auf den Mandatsseiten als Links dargestellt, anstatt automatisch fremde Medien zu laden.').
        stp_heading('4. Suche, veröffentlichte Inhalte und RSS',2).
        stp_paragraph('Suchbegriffe und gewählte Filter werden an den eigenen Server übermittelt, damit passende öffentlich zugängliche Anträge und Berichte angezeigt werden können. Bitte keine personenbezogenen oder vertraulichen Suchbegriffe eingeben. Die Suche erstellt im Mandatsplugin keine persönlichen Profile.').
        stp_paragraph('Öffentlich bereitgestellte Informationen aus dem Ratsinformationssystem und der Stadtratsarbeit werden redaktionell ausgewählt. Soweit darin personenbezogene Angaben vorkommen, werden sie nur auf einer für die jeweilige Veröffentlichung geeigneten rechtlichen Grundlage und soweit für die Information über die Stadtratsarbeit erforderlich verarbeitet. Nichtöffentliche Sitzungsunterlagen, vertrauliche Informationen und personenbezogene Belege werden nicht als öffentliche Websiteinhalte eingestellt.').
        stp_paragraph('Die Website bietet öffentliche RSS-Feeds und eine lesende Schnittstelle für veröffentlichte Anträge und Berichte. Andere Stellen, Medien oder Interessierte können diese Inhalte eigenverantwortlich abrufen und weiterverwenden. Entwürfe, Bewerbungen, einzelne Budgetbuchungen und interne Verwaltungsdaten werden über diese Feeds nicht bereitgestellt. Kalender- und Antragsdaten werden serverseitig aus öffentlichen Quellen aktualisiert; Leser müssen dazu keine Verbindung zu GitHub oder dem Kalenderdienst herstellen.').
        stp_heading('5. Kontakt per E-Mail, Telefon oder Post',2).
        stp_paragraph('Wenn Sie mich kontaktieren, verarbeite ich Ihre Kontaktdaten, den Inhalt der Nachricht und die für die Bearbeitung notwendigen Umstände. Zweck ist die Beantwortung Ihres Anliegens und gegebenenfalls die sachbezogene Bearbeitung in meiner Mandatsarbeit. Für allgemeine Anfragen auf der selbst betriebenen Website stützt sich die Verarbeitung auf Art. 6 Abs. 1 Buchst. f DSGVO (Interesse an der Bearbeitung von Anfragen); für vertragsbezogene Anfragen auf Art. 6 Abs. 1 Buchst. b DSGVO und bei gesetzlichen Pflichten auf Art. 6 Abs. 1 Buchst. c DSGVO. Bei Aufgaben in öffentlicher Funktion gilt die hierfür einschlägige Rechtsgrundlage.').
        stp_paragraph('Die Kontaktadresse ist ein städtisches E-Mail-Postfach. Beim Transport und der technischen Bereitstellung werden Daten auch durch die dafür zuständigen Mail- und IT-Stellen verarbeitet; die Stadt stellt für ihre Systeme eigene Datenschutzinformationen zur Verfügung. Zugang zu Vorgängen haben nur zur Bearbeitung befugte Personen. Eine Weiterleitung an Dritte, insbesondere an den Verein, erfolgt nicht automatisch. Ist für die Bearbeitung eine Weitergabe an eine zuständige Stelle erforderlich, geschieht dies nur mit rechtlicher Grundlage.').
        stp_launch_link('Datenschutz bei der Stadt Nürnberg','https://www.nuernberg.de/internet/referat2/datenschutz.html').
        stp_paragraph('Kontaktdaten werden gelöscht, sobald das Anliegen erledigt ist und kein weiterer nachvollziehbarer Aufbewahrungsgrund (z. B. eine gesetzliche Aufbewahrungspflicht oder erforderliche Rechtsverteidigung) besteht. Bitte schicken Sie besonders schutzbedürftige Angaben über einen vorab abgestimmten sicheren Weg. Werden besondere Datenkategorien im Sinne des Art. 9 DSGVO mitgeteilt, werden diese nur bei Vorliegen einer zusätzlichen zulässigen Rechtsgrundlage verarbeitet.').
        stp_heading('6. Bewerbungen für mein Stadtratsbüro',2).
        stp_paragraph('Arbeitgeber und Verantwortlicher für das Bewerbungsverfahren bin ich, Lukas Küffner, als Stadtrat; meine Kontaktdaten stehen unter Nr. 1. Bewerbungen erfolgen per E-Mail an das dort genannte Postfach, nicht über ein Bewerbungsportal. Verarbeitet werden die von Ihnen übermittelten Kontaktdaten, Unterlagen, Angaben zu Qualifikationen, Erfahrungen und Verfügbarkeit sowie gegebenenfalls Gesprächsnotizen, soweit sie für die Entscheidung über das Beschäftigungsverhältnis notwendig sind. Rechtsgrundlage sind Art. 6 Abs. 1 Buchst. b DSGVO und, soweit anwendbar, § 26 Abs. 1 BDSG; für die notwendige Abwehr von Rechtsansprüchen Art. 6 Abs. 1 Buchst. f DSGVO. Bei gesetzlichen Aufbewahrungspflichten gilt Art. 6 Abs. 1 Buchst. c DSGVO.').
        stp_paragraph('Zugriff haben nur an der Entscheidung und notwendigen technischen Bereitstellung beteiligte, befugte Personen. Bei einer Einstellung werden die erforderlichen Daten für die Personal- und Entgeltverwaltung verarbeitet und, soweit erforderlich, an die hierfür zuständigen Stellen übermittelt. Bewerbungen werden nicht auf der Website, über RSS oder an den Verein veröffentlicht oder weitergeleitet. Es gibt keinen Bewerberpool und keine ausschließlich automatisierte Auswahlentscheidung. Die Bereitstellung der erforderlichen Angaben ist freiwillig; ohne sie ist eine Prüfung der Bewerbung gegebenenfalls nicht möglich.').
        stp_paragraph('Nicht berücksichtigte Bewerbungen werden grundsätzlich nach Abschluss des Verfahrens und spätestens sechs Monate nach der Absage gelöscht, soweit keine gesetzliche Aufbewahrung oder ein konkreter Rechtsstreit eine längere Speicherung erfordert. Bei einer Einstellung werden die dafür erforderlichen Angaben in die Personalunterlagen übernommen. Bitte keine unnötigen sensiblen Daten, Ausweiskopien oder Fotos mitsenden.').
        stp_paragraph('VOR LIVEGANG: Die praktische Löschroutine für Bewerbungs-E-Mails einschließlich Anhängen, lokalen Kopien und Backups sicherstellen; Empfänger für Personalabrechnung bzw. Auftragsverarbeiter konkretisieren, sofern sie personenbezogene Bewerbungsdaten erhalten.').
        stp_heading('7. Rechnungs- und Abrechnungsdaten',2).
        stp_paragraph('Bei Beauftragungen und ihrer Abrechnung werden die für den Auftrag, die Zahlung und den Nachweis der zweckentsprechenden Verwendung benötigten Daten verarbeitet (Art. 6 Abs. 1 Buchst. b und c DSGVO, soweit einschlägig). Hierzu gehören beispielsweise Kontakt- und Rechnungsdaten, Leistungsbeschreibung und Zahlungsinformationen. Zuständige Stellen der internen Ausschussgemeinschaft und der Stadt können die hierfür erforderlichen Belege im Rahmen der Abrechnung und Rechnungsprüfung erhalten. Die Daten bleiben entsprechend den tatsächlich einschlägigen gesetzlichen bzw. kommunalen Aufbewahrungspflichten gespeichert; die Vorlage OBM/010/2026 verweist hierfür auf § 69 KommHV-Doppik.').
        stp_heading('8. Ihre Datenschutzrechte',2).
        stp_paragraph('Nach Maßgabe der DSGVO können Sie Auskunft (Art. 15), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung (Art. 18) und, soweit die Voraussetzungen vorliegen, Datenübertragbarkeit (Art. 20) verlangen. Einer Verarbeitung nach Art. 6 Abs. 1 Buchst. e oder f können Sie aus Gründen Ihrer besonderen Situation nach Art. 21 widersprechen. Eine erteilte Einwilligung können Sie jederzeit mit Wirkung für die Zukunft widerrufen (Art. 7 Abs. 3). Für die Ausübung dieser Rechte wenden Sie sich bitte an den unter Nr. 1 genannten Kontakt.').
        stp_paragraph('Sie können sich nach Art. 77 DSGVO außerdem bei einer Datenschutzaufsichtsbehörde beschweren, insbesondere an Ihrem Aufenthalts- oder Arbeitsort oder am Ort eines vermuteten Verstoßes. In Bayern nimmt das Bayerische Landesamt für Datenschutzaufsicht (Promenade 18, 91522 Ansbach) die Aufsicht über nichtöffentliche Stellen wahr; für öffentliche, insbesondere kommunale Stellen ist der Bayerische Landesbeauftragte für den Datenschutz (Wagmüllerstraße 18, 80538 München) zuständig.').
        stp_launch_link('Bayerisches Landesamt für Datenschutzaufsicht – Beschwerde','https://www.lda.bayern.de/de/beschwerde.html').
        stp_launch_link('Bayerischer Landesbeauftragter für den Datenschutz – Beschwerde','https://www.datenschutz.bayern/service/complaint.html').
        stp_paragraph('VOR LIVEGANG: Zuständigkeit für den konkreten eigenverantwortlichen Mandatsbetrieb und die Verarbeitung im städtischen Postfach bestätigen und bei Bedarf präzisieren.').
        stp_heading('9. Sicherheit und Aktualisierung',2).
        stp_paragraph('Für den öffentlichen Betrieb wird eine verschlüsselte HTTPS-Verbindung eingesetzt. Zugriff auf redaktionelle und sonstige nichtöffentliche Daten ist auf befugte Personen begrenzt. Die Datenschutzerklärung wird bei Änderungen der eingesetzten Dienste oder der Verarbeitungszwecke aktualisiert. Eine HTTPS-Verbindung zur Website ersetzt keine Ende-zu-Ende-Verschlüsselung von E-Mails.');
}
// Original announcement, retained only to recognize unchanged draft content during upgrades.
function stp_jobs_blocks_170() {
    return stp_paragraph('Du hast Lust, Kommunalpolitik verständlich zu vermitteln und die Arbeit im Nürnberger Stadtrat mitzugestalten? Für mein Stadtratsbüro suche ich Unterstützung, insbesondere in der digitalen Öffentlichkeitsarbeit.').
        stp_heading('Mitarbeiter:in für Social Media und Stadtratsarbeit (m/w/d)',2).
        stp_group(stp_launch_lines(['Minijob · ca. 32 Stunden im Monat (rund 7–8 Stunden pro Woche)','16 € brutto pro Stunde','Arbeitsort: Nürnberg, Stadtratsbüro','Beginn: frühestens Februar 2027, nach Absprache']),'','stp-job-facts').
        stp_heading('Deine Aufgaben',2).
        stp_paragraph('Schwerpunkt Social Media: Themen aus der Stadtratsarbeit verständlich aufbereiten, Ideen für Beiträge und wiederkehrende Formate entwickeln, Fotos und kurze Videos erstellen und bearbeiten, Beiträge redaktionell vorbereiten und die Veröffentlichung auf den Mandatskanälen unterstützen.').
        stp_paragraph('Außerdem unterstützt du mich bei der Recherche zu kommunalpolitischen Themen, der Vorbereitung von Sitzungen, Anträgen und Anfragen, der Pflege der Mandatswebsite, der Kommunikation und der Büroorganisation.').
        stp_paragraph('Die Stelle dient ausschließlich meiner Stadtratsarbeit. Vereins- und Parteiarbeit sowie Wahlkampf gehören nicht zu den Aufgaben.').
        stp_heading('Das bringst du mit',2).
        stp_paragraph('Interesse an Kommunalpolitik und daran, komplexe Themen verständlich zu vermitteln. Du schreibst sicher auf Deutsch, arbeitest zuverlässig, eigenständig und sorgfältig und hast Freude an digitalen Werkzeugen und dem Erstellen von Social-Media-Inhalten. Erste Erfahrungen mit Grafik, Foto oder Video sind willkommen, aber kein Muss. Ein verantwortungsvoller Umgang mit vertraulichen Informationen ist selbstverständlich.').
        stp_heading('Was dich erwartet',2).
        stp_paragraph('Ein direkter Einblick in die Arbeit eines Einzelstadtrats, abwechslungsreiche Aufgaben, kurze Abstimmungswege und eine eigenständige Mitarbeit an der öffentlichen Vermittlung von Kommunalpolitik. Arbeitszeiten stimmen wir gemeinsam ab.').
        stp_heading('Interesse?',2).
        stp_paragraph('Schick mir eine kurze Vorstellung und einen Lebenslauf per E-Mail. Wenn du bereits Beispiele deiner Arbeit hast, kannst du sie gerne freiwillig ergänzen. Bewerbungen sind unabhängig von Geschlecht, Herkunft, Religion, Behinderung, Alter oder sexueller Identität willkommen. Arbeitgeber bin ich, Lukas Küffner, als Stadtrat; die Stelle ist kein Arbeitsverhältnis mit der Stadt Nürnberg oder dem Verein.').
        stp_launch_email().stp_shortcode_block('stadtrat_bewerbungsdatenschutz');
}
// Native Gutenberg list/list-item blocks, editable without extra plugins.
function stp_job_list($items) {
    $out='<!-- wp:list --><ul class="wp-block-list">';
    foreach ($items as $item) $out.='<!-- wp:list-item --><li>'.esc_html($item).'</li><!-- /wp:list-item -->';
    return $out.'</ul><!-- /wp:list -->'."\n";
}
function stp_jobs_blocks_181() {
    return stp_heading('Mitarbeiter:in für Social Media und Stadtratsarbeit (m/w/d)',2).
        stp_paragraph('Du hast Lust, Kommunalpolitik verständlich zu machen? Du entwickelst gern kreative Ideen für Social Media und möchtest erleben, wie Entscheidungen im Nürnberger Stadtrat entstehen? Dann freue ich mich darauf, dich kennenzulernen! Für mein Stadtratsbüro suche ich Unterstützung mit Schwerpunkt digitale Öffentlichkeitsarbeit.').
        stp_group(stp_launch_lines(['Minijob · ca. 32 Stunden im Monat (rund 7–8 Stunden pro Woche)','16 € brutto pro Stunde','Arbeitsort: Nürnberg, Stadtratsbüro · teilweise mobil nach Absprache','Beginn: frühestens Februar 2027, nach Absprache']),'','stp-job-facts').
        stp_heading('Deine Aufgaben',2).
        stp_job_list([
            'Entwickle gemeinsam mit mir Ideen für verständliche Beiträge, regelmäßige Formate und einen Redaktionsplan für die Mandatskanäle.',
            'Erstelle und bearbeite Fotos, kurze Videos, Reels, Stories und Grafiken; bereite Beiträge redaktionell vor und unterstütze ihre Veröffentlichung nach Abstimmung.',
            'Begleite ausgewählte öffentliche Stadtratssitzungen und kommunalpolitische Termine, soweit es für die Berichterstattung sinnvoll ist.',
            'Recherchiere kommunalpolitische Themen, unterstütze die Vorbereitung von Anträgen, Anfragen und Sitzungen und hilf bei der Pflege der Mandatswebsite und bei der Büroorganisation.',
        ]).
        stp_paragraph('Der Schwerpunkt liegt auf Social Media und kreativer Öffentlichkeitsarbeit. Die Stelle dient ausschließlich meiner Stadtratsarbeit; Vereins- und Parteiarbeit sowie Wahlkampf sind nicht Teil deiner Aufgaben.').
        stp_heading('Das bringst du mit',2).
        stp_job_list([
            'Neugier auf Kommunalpolitik und Freude daran, auch komplexe Themen verständlich zu erklären.',
            'Ein gutes Sprachgefühl, sichere Deutschkenntnisse und Interesse an sozialen Medien, Bildern und Videos.',
            'Eine eigenständige, zuverlässige und strukturierte Arbeitsweise sowie einen diskreten Umgang mit vertraulichen Informationen.',
            'Erste Erfahrung mit Content-Erstellung, Grafik- oder Videoschnitt-Tools ist hilfreich. Interesse an digitalen Werkzeugen, KI und Open-Source-Software ist willkommen, aber kein Muss.',
        ]).
        stp_paragraph('Ein bestimmter Studiengang oder eine abgeschlossene Berufs- bzw. Hochschulausbildung ist nicht erforderlich. Studierende, Auszubildende und Quereinsteiger:innen sind ausdrücklich willkommen.').
        stp_heading('Was dich erwartet',2).
        stp_job_list([
            'Flexible Arbeitszeiten nach gemeinsamer Absprache – gut mit Studium, Ausbildung oder anderen Verpflichtungen vereinbar.',
            'Ein zentral gelegenes Stadtratsbüro in Nürnberg und die Möglichkeit, einen Teil der Aufgaben nach Absprache mobil zu erledigen.',
            'Vorhandene Foto-, Audio- und Videotechnik für die kreative Arbeit; Raum für eigene Formate und Ideen.',
            'Ein unmittelbarer Einblick in die kommunalpolitische Entscheidungsarbeit, kurze Abstimmungswege und abwechslungsreiche Aufgaben.',
        ]).
        stp_heading('Interesse?',2).
        stp_paragraph('Schick mir eine kurze Vorstellung und deinen Lebenslauf per E-Mail, gerne zusammen als PDF. Wenn du bereits eigene Beiträge, Videos oder andere Arbeitsproben erstellt hast, kannst du sie freiwillig mitschicken. Ein Bewerbungsfoto ist nicht erforderlich.').
        stp_paragraph('Ich freue mich über Bewerbungen unabhängig von Geschlecht, Herkunft, Religion, Behinderung, Alter oder sexueller Identität. Arbeitgeber bin ich, Lukas Küffner, als Stadtratsmitglied für PIRATEN & Humanisten e.V.; die Stelle ist kein Arbeitsverhältnis mit der Stadt Nürnberg oder dem Verein.').
        stp_launch_email().stp_shortcode_block('stadtrat_bewerbungsdatenschutz');
}
function stp_launch_migrate_job_174() {
    if (get_option('stp_launch_job_174')) return true;
    $id=stp_launch_page_map()['stellen']??0;
    if (!$id) return true;
    if (get_post_type($id)==='page' && get_post_status($id)==='draft' && !get_post_field('post_password',$id)) {
        $old=get_post_field('post_content',$id);
        $original=stp_jobs_blocks_170();
        // Keep individual changes and any additional editorial content.
        if (substr_count($old,$original)===1) {
            $new=str_replace($original,stp_jobs_blocks_181(),$old);
            $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$new]),true);
            if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_job_update','Stellenausschreibung konnte nicht aktualisiert werden.');
        }
    }
    update_option('stp_launch_job_174',true,false);
    return true;
}
function stp_launch_maybe_migrate_job() {
    if (current_user_can('manage_options')) stp_launch_migrate_job_174();
}
function stp_render_bewerbungsdatenschutz() {
    $url=stp_launch_application_privacy_url();
    if (!$url && stp_lan_job_preview_request()) $url=stp_launch_footer_url('datenschutz');
    return $url?'<p><a href="'.esc_url($url).'">Datenschutzerklärung und Hinweise zur Verarbeitung von Bewerbungsdaten</a></p>':'<p>Die Datenschutzinformationen zum Bewerbungsverfahren werden vor der Veröffentlichung der Ausschreibung bereitgestellt.</p>';
}
function stp_launch_imprint_url() {
    return stp_public_page_url(stp_launch_page_map()['impressum']??0) ?: stp_public_page_url((int)get_option('stp_legal_page'));
}
function stp_launch_privacy_url() {
    return stp_public_page_url(stp_launch_page_map()['datenschutz']??0) ?: stp_public_page_url((int)get_option('wp_page_for_privacy_policy'));
}
function stp_launch_application_privacy_url() {
    return stp_public_page_url(stp_launch_page_map()['datenschutz']??0);
}
// The isolated LAN stack opts in via a non-database MU plugin flag.
// Never change draft status, REST access or production publication guards.
function stp_lan_preview_post($key) {
    $flag=$key==='stellen'?'STP_LAN_JOB_PREVIEW':'STP_LAN_LEGAL_PREVIEW';
    if (!in_array($key,['stellen','impressum','datenschutz'],true) ||
        !defined($flag) || constant($flag)!==true ||
        wp_get_environment_type()!=='local' || (int)get_option('blog_public')!==0) return null;
    $host=wp_parse_url(home_url('/'),PHP_URL_HOST);
    if (!filter_var($host,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)) return null;
    $parts=explode('.',$host);
    if (!($parts[0]==='10' || ($parts[0]==='192' && $parts[1]==='168') ||
        ($parts[0]==='172' && (int)$parts[1]>=16 && (int)$parts[1]<=31))) return null;
    $id=stp_launch_page_map()[$key]??0;
    $post=$id?get_post($id):null;
    return $post && $post->post_type==='page' && $post->post_status==='draft' && !$post->post_password ? $post : null;
}
function stp_lan_job_preview_post() { return stp_lan_preview_post('stellen'); }
function stp_lan_job_preview_request() {
    return is_front_page() && !is_feed() && !is_admin() &&
        isset($_GET['stp_lan_stellen']) && $_GET['stp_lan_stellen']==='1' ? stp_lan_job_preview_post() : null;
}
function stp_lan_legal_preview_request() {
    $key=$_GET['stp_lan_legal']??'';
    return is_front_page() && !is_feed() && !is_admin() && in_array($key,['impressum','datenschutz'],true)
        ? stp_lan_preview_post($key) : null;
}
function stp_lan_preview_request() {
    return stp_lan_job_preview_request() ?: stp_lan_legal_preview_request();
}
function stp_launch_footer_url($key) {
    if (!in_array($key,['impressum','datenschutz'],true)) return '';
    $managed=stp_public_page_url(stp_launch_page_map()[$key]??0);
    if ($managed) return $managed;
    if (stp_lan_preview_post($key)) return add_query_arg('stp_lan_legal',$key,home_url('/'));
    return $key==='impressum'?stp_launch_imprint_url():stp_launch_privacy_url();
}
function stp_launch_job_url() {
    // Don't advertise for applications without a published, unprotected privacy notice.
    $public=stp_launch_application_privacy_url()?stp_public_page_url(stp_launch_page_map()['stellen']??0):'';
    return $public ?: (stp_lan_job_preview_post()?add_query_arg('stp_lan_stellen','1',home_url('/')):'');
}
function stp_launch_job_link() {
    $url=stp_launch_job_url();
    $preview=stp_lan_job_preview_post();
    return $url?'<aside class="stp-job-teaser"><div><h2>Unterstützung für mein Stadtratsbüro gesucht</h2><p>Minijob · Social Media und Stadtratsarbeit'.($preview?' · Lokale Vorschau':'').'</p></div><a class="stp-text-link" href="'.esc_url($url).'">Zur Stellenausschreibung →</a></aside>':'';
}
// Do not publish pages containing review instructions; editors can complete them normally.
function stp_launch_publish_guard($data,$postarr) {
    $id=(int)($postarr['ID']??0);
    $key=$id?stp_launch_page_key($id):'';
    if (!$key || !in_array($data['post_status']??'', ['publish','future'],true)) return $data;
    if (strpos($data['post_content']??'','VOR LIVEGANG:')!==false || ($key==='stellen' && !stp_launch_application_privacy_url())) $data['post_status']='draft';
    return $data;
}
function stp_launch_rest_guard($prepared,$request) {
    if (is_wp_error($prepared)) return $prepared;
    $id=(int)$request->get_param('id');
    $key=$id?stp_launch_page_key($id):'';
    if (!$key || !in_array($prepared->post_status??get_post_status($id),['publish','future'],true)) return $prepared;
    $content=$prepared->post_content??get_post_field('post_content',$id);
    if (strpos($content,'VOR LIVEGANG:')!==false) return new WP_Error('stp_launch_review','Vor der Veröffentlichung alle Hinweise „VOR LIVEGANG:“ klären, anpassen und entfernen.',['status'=>400]);
    if ($key==='stellen' && !stp_launch_application_privacy_url()) return new WP_Error('stp_launch_privacy','Bitte zuerst die Datenschutzerklärung einschließlich Bewerbungsdaten veröffentlichen.',['status'=>400]);
    return $prepared;
}
function stp_launch_privacy_published($new,$old,$post) {
    if ($new==='publish' && stp_launch_page_key($post->ID)==='datenschutz' && !$post->post_password &&
        !stp_public_page_url((int)get_option('wp_page_for_privacy_policy')))
        update_option('wp_page_for_privacy_policy',$post->ID);
}
function stp_prepare_launch_pages() {
    if (!get_option('stp_imported')) return new WP_Error('stp_import_required','Bitte zuerst die Mandatsinhalte importieren.');
    if (!stp_lock()) return new WP_Error('stp_busy','Ein Import läuft bereits.');
    try {
        $map=stp_launch_page_map();
        $contents=['impressum'=>stp_imprint_blocks(),'datenschutz'=>stp_privacy_blocks(),'stellen'=>stp_jobs_blocks()];
        foreach (stp_launch_specs() as $key=>[$title,$slug]) {
            if (!empty($map[$key])) {
                if (get_post_type($map[$key])!=='page' || get_post_status($map[$key])==='trash') return new WP_Error('stp_launch_missing','Eine vorbereitete Seite liegt im Papierkorb oder fehlt. Bitte manuell prüfen.');
                continue;
            }
            $id=stp_find('page','launch-v1:'.$key);
            if (!$id) {
                // Reuse only the untouched original impression draft. Never replace published/custom content.
                $legacy=(int)get_option('stp_legal_page');
                if ($key==='impressum' && $legacy && get_post_type($legacy)==='page' && get_post_status($legacy)==='draft' && !get_post_field('post_password',$legacy) &&
                    get_post_meta($legacy,'_stp_source_key',true)==='seed:impressum' && get_post_field('post_content',$legacy)===stp_legal_blocks()) {
                    $id=wp_update_post(wp_slash(['ID'=>$legacy,'post_title'=>$title,'post_name'=>$slug,'post_content'=>$contents[$key],'meta_input'=>['_wp_page_template'=>'stp-portal.php']]),true);
                } else {
                    $id=wp_insert_post(wp_slash(['post_type'=>'page','post_title'=>$title,'post_name'=>$slug,'post_content'=>$contents[$key],'post_status'=>'draft',
                        'comment_status'=>'closed','ping_status'=>'closed','meta_input'=>['_stp_source_key'=>'launch-v1:'.$key,'_wp_page_template'=>'stp-portal.php']]),true);
                }
            }
            if (is_wp_error($id) || !$id) return is_wp_error($id)?$id:new WP_Error('stp_launch_create','Seite konnte nicht angelegt werden.');
            $map[$key]=(int)$id;
            update_option('stp_launch_pages',$map,false);
        }
        $address=stp_launch_migrate_address();
        if (is_wp_error($address)) return $address;
        $job=stp_launch_migrate_job_174();
        if (is_wp_error($job)) return $job;
        $legal=stp_launch_migrate_legal_181();
        if (is_wp_error($legal)) return $legal;
        $legal=stp_launch_migrate_legal_182();
        if (is_wp_error($legal)) return $legal;
        // Migrate only the plugin's exact original mailto link on active, managed pages.
        $ids=stp_page_map();
        $contacts=$ids?[$ids['home']??0,$ids['profil']??0]:[(int)get_option('stp_portal_page')];
        if (!get_option('stp_city_email_migrated')) {
            foreach (array_unique(array_filter($contacts)) as $id) {
                if (get_post_type($id)!=='page' || !in_array(get_post_status($id),['draft','publish'],true) || get_post_field('post_password',$id)) continue;
                $old=get_post_field('post_content',$id);
                $new=str_replace('mailto:Lukas.kueffner@piraten-und-humanisten.de','mailto:lukas.kueffner@stadt.nuernberg.de',$old);
                if ($new!==$old) {
                    $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$new]),true);
                    if (is_wp_error($result) || !$result) return is_wp_error($result)?$result:new WP_Error('stp_launch_email','Kontaktlink konnte nicht aktualisiert werden.');
                }
            }
            update_option('stp_city_email_migrated',true,false);
        }
        return 'Impressum, Datenschutz und Stellenausschreibung vorbereitet. Bitte im Blockeditor prüfen; nichts wurde veröffentlicht.';
    } finally {delete_option('stp_import_lock');}
}
function stp_launch_admin_action() {
    if (!current_user_can('manage_options')) wp_die('Keine Berechtigung.', '', ['response'=>403]);
    check_admin_referer('stp_launch');
    if (empty($_POST['confirm'])) wp_die('Bitte Vorbereitung bestätigen.');
    $result=stp_prepare_launch_pages();
    wp_safe_redirect(add_query_arg('stp_done',is_wp_error($result)?$result->get_error_message():$result,admin_url('admin.php?page=stp-dashboard')));
    exit;
}
// Limit privacy defaults to the mandate portal; do not alter unrelated site pages.
function stp_launch_portal_view() {
    if (is_admin()) return false;
    $id=get_queried_object_id();
    return (is_page() && $id && (get_page_template_slug($id)==='stp-portal.php' || (stp_portal_id() && in_array($id,[(int)get_option('stp_legal_page'),(int)get_option('wp_page_for_privacy_policy')],true)))) ||
        (stp_portal_id() && is_singular(['stp_antrag','stp_bericht','stp_dossier']));
}
function stp_launch_privacy_defaults() {
    if (!stp_launch_portal_view()) return;
    remove_action('wp_head','print_emoji_detection_script',7);
    remove_action('wp_enqueue_scripts','wp_enqueue_emoji_styles');
    remove_action('wp_print_styles','print_emoji_styles');
    if (!headers_sent()) header('Referrer-Policy: no-referrer');
}
function stp_launch_resource_hints($urls,$type) {
    if (!stp_launch_portal_view() || !in_array($type,['dns-prefetch','preconnect'],true)) return $urls;
    $host=wp_parse_url(home_url('/'),PHP_URL_HOST);
    return array_values(array_filter($urls, function($entry) use($host) {
        $url=is_array($entry)?($entry['href']??''):$entry;
        $domain=wp_parse_url($url,PHP_URL_HOST);
        return $domain && $domain===$host;
    }));
}
function stp_launch_external_embed($content,$block) {
    if (!stp_launch_portal_view()) return $content;
    $url=esc_url($block['attrs']['url']??'', ['http','https']);
    return $url?'<p><a href="'.$url.'" rel="noreferrer">Externen Beitrag öffnen</a></p>':'<p>Externer Beitrag ist nicht verfügbar.</p>';
}
