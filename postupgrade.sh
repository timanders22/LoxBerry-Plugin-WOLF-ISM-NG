#!/bin/sh

# To use important variables from command line use the following code:
# [upgrade_daten] Argumente des Installers festhalten und den Baustein laden; am Ende raeumt er den Stand
# [upgrade_daten] fuer den Abbruchfall ab.
UPGD_ORDNER="$3"; UPGD_WURZEL="$5"
[ -f "$(dirname "$0")/upgrade_daten.sh" ] && . "$(dirname "$0")/upgrade_daten.sh"

COMMAND=$0    # Zero argument is shell command
PTEMPDIR=$1   # First argument is temp folder during install
PSHNAME=$2    # Second argument is Plugin-Name for scipts etc.
PDIR=$3       # Third argument is Plugin installation folder
PVERSION=$4   # Forth argument is Plugin version
#LBHOMEDIR=$5 # Comes from /etc/environment now. Fifth argument is
              # Base folder of LoxBerry

# Combine them with /etc/environment
PCGI=$LBPCGI/$PDIR
PHTML=$LBPHTML/$PDIR
PTEMPL=$LBPTEMPL/$PDIR
PDATA=$LBPDATA/$PDIR
PLOG=$LBPLOG/$PDIR # Note! This is stored on a Ramdisk now!
PCONFIG=$LBPCONFIG/$PDIR
PSBIN=$LBPSBIN/$PDIR
PBIN=$LBPBIN/$PDIR
PTEMPPATH=$6  # Sechstes Argument: voller Arbeitsordner des Installers

# Zum Sicherungsort siehe preupgrade.sh. Er wird aus DEMSELBEN Argument
# gerechnet wie dort - das ist die eine Stelle, an der beide Skripte nicht
# auseinanderlaufen koennen. Ein Merker .upgrade_pfad im Konfigurationsordner
# stand hier bis 02.09.2026 an erster Stelle; purge_installation entfernt
# dieses Verzeichnis, bevor dieses Skript laeuft, der Zweig war also tot.
if [ -n "$PTEMPPATH" ] && [ -d "$PTEMPPATH" ]; then
    SICHERUNG="$PTEMPPATH/wolf_ng_upgrade"
else
    SICHERUNG="/tmp/${PDIR}.SAVE"
fi

# Die Wurzel aus dem fuenften Argument, gueltig nur mit config/plugins und
# data/plugins darunter (Muster 1 der Nachlese). Die Ordner werden daraus
# gerechnet, nicht aus $LBPCONFIG/$LBPBIN: fehlten die in der Umgebung, hiess
# es bis 3.1.4 "/wolf_ng/wolf_server", und der Dienst wurde nach der
# Aktualisierung nicht neu gestartet (Fall W21, Pruefung-WOLF-ISM-NG-3.1.4).
WI_BASE="${5:-$LBHOMEDIR}"
if [ -z "$WI_BASE" ] || [ ! -d "$WI_BASE/config/plugins" ] || [ ! -d "$WI_BASE/data/plugins" ]; then
    echo "<WARNING> Die LoxBerry-Wurzel ('$WI_BASE') traegt kein config/plugins und"
    echo "<WARNING> data/plugins - Konfiguration nicht zurueckgeholt, Dienst nicht neu gestartet."
    exit 1
fi
PCONFIG="$WI_BASE/config/plugins/$PDIR"
PBIN="$WI_BASE/bin/plugins/$PDIR"

# Zurueckgeholt wird nach INHALT, nie blind (Muster 9 der Nachlese): traegt
# die gesicherte wolf_ism8i.conf keine Zeile "enable 0|1", bleibt die
# Vorgabe stehen, und die Sicherung bleibt liegen. Bis 3.1.4 legte
# "cp -p -r" jede Sicherung ueber die Vorgabe und meldete "wiederhergestellt"
# (Fall W20). Dieselbe Regel wie in preupgrade.sh und postinstall.sh.
wi_hat_inhalt() {
    [ -f "$1" ] && grep -Eiq '^[[:space:]]*enable[[:space:]]+[01][[:space:]]*$' "$1" \
        && [ "$(tr -d '\000' < "$1" | wc -c)" -eq "$(wc -c < "$1")" ]
}
wi_ist_vorgabe() {
    [ -s "$1" ] && [ -s "$2" ] || return 1
    ! grep -Ev '^[[:space:]]*(#|$)' "$1" | grep -qvxFf "$2"
}
WI_ZURUECK=0
if [ -d "$SICHERUNG" ]; then
    WI_WERK="${6:-$(pwd)}/config/wolf_ism8i.conf"
    if wi_ist_vorgabe "$SICHERUNG/wolf_ism8i.conf" "$WI_WERK" && wi_hat_inhalt "$PCONFIG/wolf_ism8i.conf" \
            && ! wi_ist_vorgabe "$PCONFIG/wolf_ism8i.conf" "$WI_WERK"; then
        rm -f "$SICHERUNG/wolf_ism8i.conf"
        cp -p -r "$SICHERUNG/." "$PCONFIG/" 2>/dev/null
        WI_ZURUECK=1
        echo "<WARNING> Die gesicherte Konfiguration war die mitgelieferte Vorgabe; es gilt der Stand der Zweitschrift."
    elif wi_hat_inhalt "$SICHERUNG/wolf_ism8i.conf"; then
        echo "<INFO> Copy back existing config files $SICHERUNG/* -> $PCONFIG/"
        cp -p -r "$SICHERUNG/." "$PCONFIG/" 2>/dev/null
        if cmp -s "$SICHERUNG/wolf_ism8i.conf" "$PCONFIG/wolf_ism8i.conf"; then
            WI_ZURUECK=1
            echo "<OK> Konfiguration wiederhergestellt."
        else
            echo "<WARNING> Die gesicherte Konfiguration liess sich nicht zurueckschreiben."
            echo "<WARNING> Sie liegt unter $SICHERUNG."
        fi
    else
        if [ -s "$SICHERUNG/wolf_ism8i.conf" ]; then
            mv -f "$SICHERUNG/wolf_ism8i.conf" "$SICHERUNG/wolf_ism8i.conf.kaputt" 2>/dev/null
        else
            rm -f "$SICHERUNG/wolf_ism8i.conf"
        fi
        cp -p -r "$SICHERUNG/." "$PCONFIG/" 2>/dev/null && WI_ZURUECK=1
        if wi_hat_inhalt "$PCONFIG/wolf_ism8i.conf" && ! wi_ist_vorgabe "$PCONFIG/wolf_ism8i.conf" "$WI_WERK"; then
            echo "<WARNING> wolf_ism8i.conf fehlte vor dem Update, war leer oder beschaedigt; es gilt der Stand der Zweitschrift."
        else
            echo "<WARNING> wolf_ism8i.conf fehlte vor dem Update, war leer oder beschaedigt, und es gibt keine brauchbare"
            echo "<WARNING> Zweitschrift; es gelten die Werkseinstellungen."
        fi
    fi
else
    echo "<WARNING> Keine gesicherte Konfiguration unter $SICHERUNG gefunden."
fi

# Hier stand "rm -f $MERKER". Mit dem Merker ist auch das entfallen - die
# Variable gab es danach nicht mehr, und "rm -f ''" ist kein Aufraeumen.
# Der Arbeitsordner des Installers wird von LoxBerry selbst aufgeraeumt.
# Nur der Rueckfallweg unter /tmp gehoert uns - und er faellt nur, wenn die
# Rueckholung nach Inhalt gelang.
if [ "$WI_ZURUECK" = "1" ]; then
    case "$SICHERUNG" in
        /tmp/*) rm -rf "$SICHERUNG" ;;
    esac
fi

# Gruppe 5 / MQTT (3.1.12, Entwurf wo E2, Hausherr 21.10.2026): eine Konfiguration aus 3.1.11 kennt die drei neuen
# Schluessel nicht. Der alte Schreibweg (publish auf das Zustandsthema) wirkte dort ohne Haken - er gilt weiter
# (mqtt_zustand_schreiben 1), damit bestehende Anlagen mit der alten Ausgangsvorlage weiter schalten. Die beiden
# Haken der Befehlsbruecke kommen ab Werk aus dazu. Nur angehaengt, was fehlt; VOR dem Neustart des Dienstes,
# der den Schluessel liest.
WI_CONF="$PCONFIG/wolf_ism8i.conf"
if [ -f "$WI_CONF" ]; then
    for WI_KV in "mqtt_zustand_schreiben 1" "befehle_mqtt_ein 0" "befehle_mqtt_steuern 0"; do
        WI_K=${WI_KV%% *}
        if ! grep -Eq "^[[:space:]]*$WI_K[[:space:]]" "$WI_CONF"; then
            if printf '%s\n' "$WI_KV" >> "$WI_CONF" 2>/dev/null; then
                echo "<INFO> Konfiguration ergaenzt: $WI_KV"
            else
                echo "<WARNING> Konfiguration nicht ergaenzt ($WI_KV) - es gilt die Vorgabe."
            fi
        fi
    done
fi

# Die Marke aus preupgrade.sh. Dieses Skript ist das LETZTE Hakenskript
# dieser Linie: preroot, preupgrade, postinstall, postupgrade - ein
# postroot.sh gibt es hier nicht.
# 3.1.23 (Frage 50, Entscheidung des Hausherrn 18.11.2026): Konfiguration und Zweitschrift tragen 0600. Die
# Sicherung kommt oben mit cp -p zurueck; eine Zweitschrift aus 3.1.22 oder frueher trug 0644.
for WI_R in "$WI_CONF" "$WI_BASE/config/plugins/$PDIR.backup.wolf_ism8i.conf"; do
    [ -f "$WI_R" ] || continue
    chmod 600 "$WI_R" 2>/dev/null || echo "<WARNING> Die Rechte von $WI_R liessen sich nicht auf 0600 setzen."
done

WI_MARKE="$WI_BASE/data/plugins/$PDIR.upgrade_laeuft"

enabled=$(awk '/^enable[ \t]/{print $2}' "$PCONFIG/wolf_ism8i.conf" 2>/dev/null)
enabled=${enabled:-0}

if [ "$enabled" -eq "1" ]; then
    # Enable
    echo "<INFO> Restarting server"
    # WI_START_TROTZ_MARKE=1: bin/wolf_server startet seit 3.1.3 nicht,
    # solange die Marke gilt. Hier ist sie die eigene, und dieser Start ist
    # der letzte Schritt der Installation. Ohne die Ausnahme bliebe der
    # Dienst bis zum naechsten Waechterlauf aus - bis zu fuenf Minuten.
    WI_START_TROTZ_MARKE=1 LBHOMEDIR="$WI_BASE" "$PBIN/wolf_server" restart > /dev/null 2>&1
fi

# Die Marke erst NACH dem Start entfernen.
#
# Die umgekehrte Reihenfolge waere moeglich - seit 3.1.3 fragt auch
# bin/wolf_server nach der Marke -, sie ist aber falsch, und das ist
# gemessen: zwischen dem Entfernen und dem Augenblick, in dem der neue
# Dienst dasteht, sieht ein Waechterlauf weder die Marke noch einen
# laufenden Dienst und startet einen eigenen. In WSL nachgestellt am
# 18.09.2026, 120 Waechterlaeufe im Abstand von 0,02 s waehrend der
# Hakenskripte: diese Reihenfolge ein Dienst, umgekehrt (Fall C9) mehr als
# einer.
#
# Kein trap EXIT: diese Datei ist ein sh-Skript ohne vorzeitigen Ausstieg,
# und ein EXIT-Trap wird in dash auch von einer Unterschale ausgeloest - die
# Marke fiele dann schon bei der Kommandoersetzung darueber.
#
# Entfernt wird immer, auch wenn der Start unterblieb: sonst sperrte die
# Marke den Waechter eine Stunde lang.
rm -f "$WI_MARKE"

# ---------- Befehlsbruecke (Gruppe 5 / MQTT, 3.1.12) ----------
# Erst nach der Marke (sonst startet befehlsbruecke.sh nicht - "Aktualisierung im Gang"); sie startet nur mit dem
# Haken "Befehle ueber MQTT annehmen" bei eingeschaltetem Server. Rueckgabe nicht ausgewertet: der Minutentakt
# versucht es erneut.
BBSH="$PBIN/befehlsbruecke.sh"
if [ -f "$BBSH" ]; then
    BB_AUS=$(timeout 40 bash "$BBSH" start 2>&1 | head -n 1)
    case "$BB_AUS" in
        *gestartet*|*laeuft*) echo "<OK> Befehlsbruecke: $BB_AUS" ;;
        "Haken aus - kein Start.") echo "<INFO> Befehlsbruecke: aus (Reiter MQTT, Haken 'Befehle ueber MQTT annehmen')." ;;
        Aktualisierung*) echo "<INFO> Befehlsbruecke: $BB_AUS" ;;
        *) echo "<WARNING> Befehlsbruecke: $BB_AUS - der Minutentakt versucht es erneut." ;;
    esac
fi

# Exit with Status 0
# [upgrade_daten] Alles ist zurueckgespielt: den Stand fuer den Abbruchfall abraeumen.
if command -v upgrade_daten_fertig >/dev/null 2>&1; then upgrade_daten_fertig "$UPGD_ORDNER" "$UPGD_WURZEL"; fi
exit 0
