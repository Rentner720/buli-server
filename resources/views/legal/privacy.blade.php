@extends('layouts.app')

@section('content')

    {{-- Privacy content --}}
    <main class="min-h-screen bg-gray-50 px-4 py-8 sm:px-6 lg:py-12">

        <div class="mx-auto max-w-4xl">

            <div class="rounded-2xl mb-10 border border-gray-200 bg-white p-6 shadow-sm sm:p-10">

                <h1 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">
                    Legal
                </h1>

                <section>

                    <p class="mt-4 leading-7">
                        „Bundesliga Tipps“ ist die technische Plattform einer seit vielen Jahren
                        bestehenden privaten Tippgemeinschaft.
                    </p>

                    <p class="mt-4 leading-7">
                        Die Teilnahme ist auf einen persönlich bekannten und begrenzten
                        Teilnehmerkreis beschränkt. Die Mitglieder nehmen auf Grundlage der
                        innerhalb der Tippgemeinschaft vereinbarten Regeln an der jährlichen
                        Bundesliga-Tipprunde teil.
                    </p>

                    <p class="mt-4 leading-7">
                        Die Website dient ausschließlich der technischen Verwaltung der
                        Tippgemeinschaft. Dazu gehören insbesondere die Abgabe und Speicherung
                        von Tipps, die Berechnung der Ergebnisse sowie die Darstellung der
                        Tabellen und Platzierungen.
                    </p>

                    <p class="mt-4 leading-7">
                        Über diese Website werden keine Einzahlungen oder Auszahlungen
                        entgegengenommen oder durchgeführt. Die Website berechnet lediglich die
                        Beträge, die sich nach den vereinbarten Regeln für die jeweiligen
                        Teilnehmer ergeben.
                    </p>

                    <p class="mt-4 leading-7">
                        Der Betreiber der Website erzielt aus der Tippgemeinschaft keinen
                        Gewinn und erhält keine Provision oder sonstige Vergütung.
                    </p>

                    <p class="mt-4 leading-7">
                        Die Einzelheiten der Tippgemeinschaft, einschließlich der Beiträge,
                        Auszahlungsregeln und Verwendung eines verbleibenden Betrags, sind den
                        Teilnehmern bekannt und werden innerhalb der Tippgemeinschaft vereinbart.
                    </p>

                </section>

            </div>


            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-10">

                <h1 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">
                    Datenschutzerklärung
                </h1>

                <p class="mt-3 text-sm text-gray-500">
                    Stand: 21.08.2026
                </p>


                <div class="mt-10 space-y-10 text-gray-700">

                    {{-- 1 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            1. Verantwortlicher
                        </h2>

                        <p class="mt-4 leading-7">
                            Verantwortlicher für die Verarbeitung personenbezogener Daten
                            auf dieser Website ist:
                        </p>

                        <div class="mt-4 rounded-lg bg-gray-50 p-4 leading-7">
                            <strong>Bundesliga Tipps</strong><br>
                            Josua Oppermann<br>
                            <a
                                href="mailto:josua.oppermann@gmail.com"
                                class="text-bundesliga hover:underline"
                            >
                                josua.oppermann@gmail.com
                            </a>
                        </div>
                    </section>


                    {{-- 2 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            2. Allgemeines zur Datenverarbeitung
                        </h2>

                        <p class="mt-4 leading-7">
                            Der Schutz Ihrer persönlichen Daten ist uns wichtig.
                            Personenbezogene Daten werden auf dieser Website nur im
                            Rahmen der geltenden datenschutzrechtlichen Vorschriften,
                            insbesondere der Datenschutz-Grundverordnung (DSGVO),
                            verarbeitet.
                        </p>

                        <p class="mt-4 leading-7">
                            Personenbezogene Daten sind alle Informationen, die sich auf
                            eine identifizierte oder identifizierbare natürliche Person
                            beziehen.
                        </p>

                        <p class="mt-4 leading-7">
                            In dieser Datenschutzerklärung informieren wir Sie darüber,
                            welche personenbezogenen Daten bei der Nutzung dieser
                            Website verarbeitet werden, zu welchen Zwecken dies erfolgt
                            und welche Rechte Ihnen zustehen.
                        </p>
                    </section>


                    {{-- 3 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            3. Bereitstellung der Website und Server-Logfiles
                        </h2>

                        <p class="mt-4 leading-7">
                            Beim Aufruf unserer Website werden durch den Webserver
                            automatisch Informationen verarbeitet. Dazu können
                            insbesondere gehören:
                        </p>

                        <ul class="mt-4 list-disc space-y-2 pl-6 leading-7">
                            <li>IP-Adresse des zugreifenden Geräts</li>
                            <li>Datum und Uhrzeit des Zugriffs</li>
                            <li>aufgerufene Seiten und Ressourcen</li>
                            <li>übertragene Datenmenge</li>
                            <li>Browsertyp und Browserversion</li>
                            <li>Betriebssystem</li>
                            <li>Referrer-URL</li>
                        </ul>

                        <p class="mt-4 leading-7">
                            Die Verarbeitung erfolgt, soweit erforderlich, um die
                            Website technisch bereitzustellen, die Sicherheit und
                            Stabilität des Systems zu gewährleisten und Fehler zu
                            erkennen und zu beheben.
                        </p>

                        <p class="mt-4 leading-7">
                            Rechtsgrundlage für diese Verarbeitung ist Art. 6 Abs. 1
                            lit. f DSGVO. Unser berechtigtes Interesse liegt in der
                            sicheren und zuverlässigen Bereitstellung unserer Website.
                        </p>

                        <p class="mt-4 leading-7">
                            Server-Logfiles werden gelöscht, sobald sie für die genannten
                            Zwecke nicht mehr erforderlich sind, sofern keine gesetzlichen
                            Aufbewahrungspflichten entgegenstehen.
                        </p>
                    </section>


                    {{-- 4 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            4. Registrierung und Benutzerkonto
                        </h2>

                        <p class="mt-4 leading-7">
                            Für die Nutzung bestimmter Funktionen unserer Website ist
                            die Erstellung eines Benutzerkontos erforderlich.
                        </p>

                        <p class="mt-4 leading-7">
                            Im Rahmen der Registrierung und Nutzung des Benutzerkontos
                            können insbesondere folgende Daten verarbeitet werden:
                        </p>

                        <ul class="mt-4 list-disc space-y-2 pl-6 leading-7">
                            <li>Name bzw. Benutzername</li>
                            <li>E-Mail-Adresse</li>
                            <li>Passwort in verschlüsselter bzw. gehashter Form</li>
                            <li>Benutzerstatus und Kontoeinstellungen</li>
                            <li>von Ihnen abgegebene Tipps</li>
                            <li>weitere Daten, die Sie freiwillig bereitstellen</li>
                        </ul>

                        <p class="mt-4 leading-7">
                            Diese Daten werden verarbeitet, um Ihr Benutzerkonto
                            bereitzustellen, die Anmeldung zu ermöglichen und die von
                            Ihnen gewünschten Funktionen der Website anzubieten.
                        </p>

                        <p class="mt-4 leading-7">
                            Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO, soweit die
                            Verarbeitung für die Durchführung des Nutzungsverhältnisses
                            erforderlich ist.
                        </p>
                    </section>


                    {{-- 5 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            5. Tipps und Spielerdaten
                        </h2>

                        <p class="mt-4 leading-7">
                            Wenn Sie als registrierter Benutzer Fußballtipps abgeben,
                            werden diese mit Ihrem Benutzerkonto verknüpft und innerhalb
                            der Website gespeichert.
                        </p>

                        <p class="mt-4 leading-7">
                            Dazu können insbesondere Ihre abgegebenen Spieltipps,
                            Ergebnisse, Punkte und Platzierungen in Tabellen gehören.
                        </p>

                        <p class="mt-4 leading-7">
                            Diese Daten werden verarbeitet, um die Tippfunktionen,
                            Auswertungen und Tabellen innerhalb der Website
                            bereitzustellen.
                        </p>
                    </section>


                    {{-- 6 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            6. Cookies und Sitzungen
                        </h2>

                        <p class="mt-4 leading-7">
                            Unsere Website verwendet technisch notwendige Cookies bzw.
                            vergleichbare Technologien, soweit dies für den Betrieb der
                            Website erforderlich ist.
                        </p>

                        <p class="mt-4 leading-7">
                            Insbesondere können Cookies dazu verwendet werden, den
                            Anmeldestatus eines Benutzers zu speichern und eine sichere
                            Sitzung zu ermöglichen.
                        </p>

                        <p class="mt-4 leading-7">
                            Technisch notwendige Cookies werden auf Grundlage von
                            § 25 Abs. 2 TDDDG eingesetzt. Soweit die Verarbeitung
                            personenbezogener Daten dabei erforderlich ist, erfolgt sie
                            auf Grundlage von Art. 6 Abs. 1 lit. f DSGVO.
                        </p>
                    </section>


                    {{-- 7 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            7. Keine Weitergabe zu Werbezwecken
                        </h2>

                        <p class="mt-4 leading-7">
                            Personenbezogene Daten werden nicht zu Werbezwecken verkauft
                            oder an Dritte zu deren eigenen Werbezwecken weitergegeben.
                        </p>

                        <p class="mt-4 leading-7">
                            Eine Weitergabe kann jedoch erfolgen, soweit dies für den
                            technischen Betrieb der Website erforderlich ist, eine
                            gesetzliche Verpflichtung besteht oder Sie zuvor eingewilligt
                            haben.
                        </p>
                    </section>


                    {{-- 8 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            8. Hosting und Nutzung von Cloudflare
                        </h2>

                        <p class="mt-4 leading-7">
                            Diese Website wird auf einem privaten Gerät in meinem eigenen
                            Netzwerk betrieben. Der eigentliche Webserver befindet sich somit
                            auf einem von mir betriebenen Gerät und wird nicht bei einem
                            klassischen externen Hosting-Anbieter gehostet.
                        </p>

                        <p class="mt-4 leading-7">
                            Für die Bereitstellung der Website unter der verwendeten eigenen
                            Domain wird der Dienst Cloudflare eingesetzt. Cloudflare fungiert
                            dabei insbesondere als DNS-Dienst und als Vermittlungs- bzw.
                            Proxy-Dienst zwischen dem Besucher und dem von mir betriebenen
                            Webserver.
                        </p>

                        <p class="mt-4 leading-7">
                            Im Rahmen der Nutzung von Cloudflare können technische
                            Verbindungsdaten verarbeitet werden. Dazu können insbesondere
                            IP-Adressen, Datum und Uhrzeit des Zugriffs, aufgerufene
                            Ressourcen sowie Informationen über das verwendete Endgerät und
                            den Browser gehören.
                        </p>

                        <p class="mt-4 leading-7">
                            Die Verarbeitung erfolgt insbesondere zur technischen Bereitstellung
                            der Website, zur Auflösung der Domain, zur Gewährleistung der
                            Sicherheit sowie zum Schutz vor missbräuchlichen oder schädlichen
                            Zugriffen.
                        </p>

                        <p class="mt-4 leading-7">
                            Soweit die Verarbeitung zur Wahrung der Sicherheit und des
                            zuverlässigen Betriebs der Website erforderlich ist, erfolgt sie
                            auf Grundlage von Art. 6 Abs. 1 lit. f DSGVO. Das berechtigte
                            Interesse liegt insbesondere in der sicheren und stabilen
                            Bereitstellung der Website sowie im Schutz der technischen
                            Infrastruktur.
                        </p>

                        <p class="mt-4 leading-7">
                            Weitere Informationen zur Verarbeitung personenbezogener Daten
                            durch Cloudflare sowie zu den dort geltenden Datenschutzbestimmungen
                            finden Sie in der Datenschutzerklärung von Cloudflare.
                        </p>
                    </section>


                    {{-- 9 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            9. Dauer der Speicherung
                        </h2>

                        <p class="mt-4 leading-7">
                            Personenbezogene Daten werden nur so lange gespeichert, wie
                            dies für die jeweiligen Zwecke erforderlich ist oder
                            gesetzliche Aufbewahrungspflichten bestehen.
                        </p>

                        <p class="mt-4 leading-7">
                            Benutzerkonten können grundsätzlich gespeichert werden,
                            solange das Benutzerkonto besteht. Nach einer Löschung des
                            Kontos werden die zugehörigen personenbezogenen Daten
                            gelöscht, soweit keine gesetzlichen Aufbewahrungspflichten
                            oder andere rechtlich zulässige Gründe für eine weitere
                            Speicherung bestehen.
                        </p>
                    </section>


                    {{-- 10 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            10. Ihre Rechte
                        </h2>

                        <p class="mt-4 leading-7">
                            Sie haben gegenüber dem Verantwortlichen grundsätzlich
                            folgende Rechte hinsichtlich Ihrer personenbezogenen Daten:
                        </p>

                        <ul class="mt-4 list-disc space-y-2 pl-6 leading-7">
                            <li>
                                Recht auf Auskunft gemäß Art. 15 DSGVO
                            </li>

                            <li>
                                Recht auf Berichtigung gemäß Art. 16 DSGVO
                            </li>

                            <li>
                                Recht auf Löschung gemäß Art. 17 DSGVO
                            </li>

                            <li>
                                Recht auf Einschränkung der Verarbeitung gemäß
                                Art. 18 DSGVO
                            </li>

                            <li>
                                Recht auf Datenübertragbarkeit gemäß Art. 20 DSGVO
                            </li>

                            <li>
                                Recht auf Widerspruch gemäß Art. 21 DSGVO
                            </li>
                        </ul>

                        <p class="mt-4 leading-7">
                            Sofern die Verarbeitung auf Ihrer Einwilligung beruht,
                            können Sie diese Einwilligung jederzeit mit Wirkung für die
                            Zukunft widerrufen. Die Rechtmäßigkeit der bis zum Widerruf
                            erfolgten Verarbeitung bleibt hiervon unberührt.
                        </p>
                    </section>


                    {{-- 11 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            11. Beschwerderecht bei einer Aufsichtsbehörde
                        </h2>

                        <p class="mt-4 leading-7">
                            Sie haben gemäß Art. 77 DSGVO das Recht, sich bei einer
                            Datenschutzaufsichtsbehörde über die Verarbeitung Ihrer
                            personenbezogenen Daten zu beschweren.
                        </p>

                        <p class="mt-4 leading-7">
                            Die Beschwerde kann insbesondere bei der für Ihren Wohnort
                            oder den Ort des mutmaßlichen Verstoßes zuständigen
                            Aufsichtsbehörde eingereicht werden.
                        </p>
                    </section>


                    {{-- 12 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            12. Datensicherheit
                        </h2>

                        <p class="mt-4 leading-7">
                            Wir setzen geeignete technische und organisatorische
                            Sicherheitsmaßnahmen ein, um personenbezogene Daten vor
                            Verlust, Missbrauch, unbefugtem Zugriff, Veränderung oder
                            Zerstörung zu schützen.
                        </p>

                        <p class="mt-4 leading-7">
                            Die Sicherheitsmaßnahmen werden entsprechend der technischen
                            Entwicklung und den bestehenden Risiken regelmäßig überprüft
                            und angepasst.
                        </p>
                    </section>


                    {{-- 13 --}}
                    <section>
                        <h2 class="text-xl font-bold text-gray-900">
                            13. Änderungen dieser Datenschutzerklärung
                        </h2>

                        <p class="mt-4 leading-7">
                            Wir behalten uns vor, diese Datenschutzerklärung anzupassen,
                            wenn dies aufgrund rechtlicher, technischer oder
                            organisatorischer Änderungen erforderlich wird.
                        </p>

                        <p class="mt-4 leading-7">
                            Es gilt jeweils die auf dieser Website veröffentlichte
                            aktuelle Fassung.
                        </p>
                    </section>


                    {{-- Contact --}}
                    <section class="border-t border-gray-200 pt-8">

                        <h2 class="text-xl font-bold text-gray-900">
                            Kontakt zum Datenschutz
                        </h2>

                        <p class="mt-4 leading-7">
                            Wenn Sie Fragen zur Verarbeitung Ihrer personenbezogenen
                            Daten oder zu Ihren Datenschutzrechten haben, können Sie sich
                            jederzeit an uns wenden:
                        </p>

                        <p class="mt-4 leading-7">
                            <strong>Josua Oppermann</strong><br>
                            <a
                                href="mailto:josua.oppermann@gmail.com"
                                class="text-bundesliga hover:underline"
                            >
                                josua.oppermann@gmail.com
                            </a>
                        </p>

                    </section>

                </div>

            </div>

        </div>

    </main>

@endsection