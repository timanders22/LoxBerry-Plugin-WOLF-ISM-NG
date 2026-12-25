#!/bin/bash

# Shell script which is executed in case of an update (if this plugin is already
# installed on the system). This script is executed as very first step (*BEFORE*
# preinstall.sh) and can be used e.g. to save existing configfiles to /tmp 
# during installation. Use with caution and remember, that all systems may be
# different!
#
# Exit code must be 0 if executed successfull. 
# Exit code 1 gives a warning but continues installation.
# Exit code 2 cancels installation.
#
# Will be executed as user "loxberry".
#
# You can use all vars from /etc/environment in this script.
#
# We add 5 additional arguments when executing this script:
# command <TEMPFOLDER> <NAME> <FOLDER> <VERSION> <BASEFOLDER>
#
# For logging, print to STDOUT. You can use the following tags for showing
# different colorized information during plugin installation:
#
# <OK> This was ok!"
# <INFO> This is just for your information."
# <WARNING> This is a warning!"
# <ERROR> This is an error!"
# <FAIL> This is a fail!"

# To use important variables from command line use the following code:
# [upgrade_daten] Argumente des Installers festhalten - unten sichert der gemeinsame Baustein
# [upgrade_daten] upgrade_daten.sh (neben diesem Skript) den ganzen Datenordner.
UPGD_ORDNER="$3"; UPGD_WURZEL="$5"
[ -f "$(dirname "$0")/upgrade_daten.sh" ] || { echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - das Paket ist unvollstaendig, nichts angefasst."; exit 2; }

COMMAND=$0    # Zero argument is shell command
PTEMPDIR=$1   # First argument is temp folder during install
PSHNAME=$2    # Second argument is Plugin-Name for scipts etc.
PDIR=$3       # Third argument is Plugin installation folder
PVERSION=$4   # Forth argument is Plugin version
#LBHOMEDIR=$5 # Comes from /etc/environment now. Fifth argument is
              # Base folder of LoxBerry
PTEMPPATH=$6  # Sixth argument is full temp path during install (see also $1)

# ---------------------------------------------------------------------------
# Marke "Aktualisierung laeuft" - als Erstes, vor jedem anderen Schritt.
#
# Der Installer legt die Cron-Datei neu an, lange bevor postupgrade.sh den
# Dienst neu startet (an der Einspeisebremse am Geraet gemessen: fast eine
# Minute, Regeln/06). Ohne die Marke standen nach einer Aktualisierung ZWEI
# Watchdogs da - in WSL gemessen am 18.09.2026, Fall C8.
#
# Sie liegt NEBEN dem Datenordner: purge_installation loescht
# data/plugins/<ordner>/ mitsamt allem, was darin liegt. Die Argumente sind
# dieselben wie unten - $3 der Ordner, $5 die LoxBerry-Wurzel.
# ---------------------------------------------------------------------------
#
# Die Wurzel gilt nur mit config/plugins UND data/plugins darunter (Regeln/06,
# Muster 1 der Nachlese). Bis 3.1.4 legte "mkdir -p $WI_BASE/data/plugins"
# den Ordner in jedem Verzeichnis an - bei leerem $5 und LBHOMEDIR ab der
# Laufwerkswurzel (Fall W17, Pruefung-WOLF-ISM-NG-3.1.4). Ohne brauchbare
# Wurzel wird gewarnt, nichts angelegt und nichts gesichert.
WI_BASE="${5:-$LBHOMEDIR}"
WI_PDIR="${3:-wolf_ng}"
# 05.11.2026: ein Ordnername mit "/" oder "." waere ein Pfad hinaus (dieselbe Formel wie MGiSmart und Govee).
case "$WI_PDIR" in
    ''|.|..|*/*) echo "<FAIL> Unbrauchbarer Ordnername '$WI_PDIR' - nichts angefasst."; exit 2 ;;
esac
if [ -z "$WI_BASE" ] || [ ! -d "$WI_BASE/config/plugins" ] || [ ! -d "$WI_BASE/data/plugins" ]; then
    echo "<WARNING> Die LoxBerry-Wurzel ('$WI_BASE') traegt kein config/plugins und"
    echo "<WARNING> data/plugins - es wurde nichts gesperrt und nichts gesichert."
    exit 2
fi
WI_MARKE="$WI_BASE/data/plugins/$WI_PDIR.upgrade_laeuft"
date +%s > "$WI_MARKE" 2>/dev/null
if [ -s "$WI_MARKE" ]; then
    echo "<OK> Dienststart bis zum Ende der Installation gesperrt."
else
    # 05.11.2026: ohne Marke haelt die Installation das Update fuer eine Neuinstallation und legt die Einstellungen beiseite; bis hierher nur eine Warnung.
    rm -f "$WI_MARKE" 2>/dev/null
    echo "<FAIL> Die Marke $WI_MARKE liess sich nicht anlegen - die Aktualisierung wird abgebrochen,"
    echo "<FAIL> die bisherige Fassung bleibt unveraendert installiert."
    exit 2
fi
# ---------- Update-Schutz (05.11.2026, Bauart Govee 0.9.34) ----------
# plugininstall.pl bricht nur bei Rueckgabewert >1 vor purge_installation ab. Die Kopie entsteht als <Ziel>.neu.<pid>, traegt 0600,
# BEVOR Inhalt hineinkommt, wird mit cmp verglichen und erst dann per mv an ihren Platz gestellt: eine heile Sicherung bleibt heil.
# 3.1.22 (Entscheidung des Hausherrn 18.11.2026, Frage 39 der Nacht: "Ich folge deinen Empfehlungen"; Hausregeln 9): vor
# dem mv bekommt die Kopie die Rechte ihres Originals (chmod --reference). Bis dahin blieb sie 0600, waehrend
# wi_config_write() die Konfiguration mit 0644 schreibt und wi_zweitschrift_ziehen() die Zweitschrift ebenso -
# zwei Rechte fuer dieselbe Datei, und postinstall.sh trug die 0600 mit cp -p auf die Konfiguration zurueck.
# 3.1.23 (Frage 50, Entscheidung des Hausherrn 18.11.2026): ein drittes Argument setzt die Rechte ausdruecklich. Die
# Zweitschrift der Konfiguration bekommt 600 wie die Konfiguration selbst (wi_config_write(), postinstall.sh,
# postupgrade.sh); bei einem Update von 3.1.22 oder frueher traegt das Original noch 0644. Die eigene
# Stoercodetabelle behaelt die Rechte ihres Originals.
ZS_FEHL=""
zs_hinlegen() {   # $1 Quelle, $2 Ziel, $3 Rechte (leer: die des Originals)
    [ -d "$2" ] && return 1
    zs_neu="$2.neu.$$"
    rm -f "$zs_neu" 2>/dev/null
    if { : > "$zs_neu"; } 2>/dev/null && chmod 600 "$zs_neu" 2>/dev/null \
       && cp "$1" "$zs_neu" 2>/dev/null && cmp -s "$1" "$zs_neu" \
       && { if [ -n "${3:-}" ]; then chmod "$3" "$zs_neu"; else chmod --reference="$1" "$zs_neu"; fi; } 2>/dev/null \
       && mv -f "$zs_neu" "$2" 2>/dev/null; then
        return 0
    fi
    rm -f "$zs_neu" 2>/dev/null
    return 1
}
zs_schluss() {   # Fehlschlag gesammelt: Marke weg, Abbruch vor purge_installation
    [ -n "$ZS_FEHL" ] || return 0
    echo "<FAIL> Nicht gesichert:$ZS_FEHL - die Aktualisierung wird abgebrochen, damit der Purge die Originale nicht loescht."
    echo "<FAIL> Die bisherige Fassung bleibt installiert. Bitte Platz und Rechte unter config/plugins und data/plugins pruefen."
    rm -f "$WI_MARKE" 2>/dev/null
    exit 2
}

# Gruppe 5 / MQTT (3.1.12): die Befehlsbruecke anhalten. Die Marke liegt schon (oben) - der Waechter im Minutentakt
# (cron.01min) startet sie bis postupgrade.sh nicht neu; es ist dieselbe Marke, die befehlsbruecke.sh liest. Bis
# 3.1.11 gab es keine Bruecke (dann fehlt die Datei).
BBSH="$WI_BASE/bin/plugins/$WI_PDIR/befehlsbruecke.sh"
if [ -f "$BBSH" ]; then
    echo "<INFO> Befehlsbruecke: $(timeout 40 bash "$BBSH" stop 2>&1 | head -n 1)"
fi

# Traegt eine Konfigurationsdatei Inhalt? Entschieden nach INHALT, nie nach
# Groesse (Muster 9 der Nachlese): eine Zeile "enable 0" oder "enable 1", die
# der Dienst und daemon/daemon lesen. Dieselbe Regel steht in postinstall.sh
# und postupgrade.sh.
wi_hat_inhalt() {
    [ -f "$1" ] && grep -Eiq '^[[:space:]]*enable[[:space:]]+[01][[:space:]]*$' "$1"
}

# Combine them with /etc/environment
PCGI=$LBPCGI/$PDIR
PHTML=$LBPHTML/$PDIR
PTEMPL=$LBPTEMPL/$PDIR
PDATA=$LBPDATA/$PDIR
PLOG=$LBPLOG/$PDIR # Note! This is stored on a Ramdisk now!
PCONFIG=$LBPCONFIG/$PDIR
PSBIN=$LBPSBIN/$PDIR
PBIN=$LBPBIN/$PDIR

# ---------------------------------------------------------------------------
# WOHIN GESICHERT WIRD
#
# Bis 2.5.1 nach /tmp/<ordner>.SAVE. Berechtigt ist der Einwand, dass /tmp
# auf dem LoxBerry fluechtig ist: bricht das Upgrade ab oder startet das
# Geraet dazwischen neu, ist die Sicherung fort.
#
# Nicht berechtigt ist der uebliche Zusatz, man solle statt dessen "$1"
# nehmen, das sei der vom Installer bereitgestellte Ordner. Der Installer
# ruft dieses Skript so auf (sbin/plugininstall.pl):
#   cd "$tempfolder" && "$script" "$tempfile" "$pname" "$pfolder" \
#                       "$pversion" "$lbhomedir" "$tempfolder"
# $1 ist $tempfile - eine Zufallskennung aus zehn Zeichen (&generate(10)),
# KEIN Pfad. Der absolute Arbeitsordner kommt als SECHSTES Argument; dieses
# Skript liest ihn oben bereits als $PTEMPPATH ein. Er liegt unter
# data/system/tmp und wird vom Installer selbst aufgeraeumt - erst NACH
# postupgrade.
# ---------------------------------------------------------------------------
if [ -n "$PTEMPPATH" ] && [ -d "$PTEMPPATH" ]; then
    SICHERUNG="$PTEMPPATH/wolf_ng_upgrade"
else
    echo "<INFO> Kein Arbeitsordner uebergeben - Rueckfall auf /tmp"
    SICHERUNG="/tmp/${PDIR}.SAVE"
fi
mkdir -p "$SICHERUNG"

# HIER STAND EIN MERKER .upgrade_pfad IM KONFIGURATIONSORDNER, den
# postupgrade.sh als ersten von drei Wegen lesen sollte - mit der
# Begruendung, ihn dort erneut zu erraten waere "die eine Stelle, an der
# beide Skripte auseinanderlaufen koennten".
#
# Er kann dort nie ankommen: purge_installation entfernt genau dieses
# Verzeichnis, bevor postupgrade laeuft. Nachgestellt: nach preupgrade da,
# nach dem Abraeumen weg. Der Zweig war tot und das rm -f darauf ebenfalls.
#
# Gefaehrlich war es nicht - der Rueckfall auf $PTEMPPATH traegt -, aber die
# Zusicherung sagte das Gegenteil dessen, was der Code tut. Beide Skripte
# rechnen den Pfad aus DEMSELBEN Argument aus, und das ist die eine Stelle,
# an der sie nicht auseinanderlaufen koennen.
#
# Ausgebaut am 02.09.2026. Die Schwesterlinie Smartmeter classic hatte
# denselben Merker schon in 2.3.14 aus demselben Grund entfernt.

# Der Konfigurationsordner aus der geprueften Wurzel, nicht aus $LBPCONFIG:
# fehlt das in der Umgebung, hiess es bis 3.1.4 "/<ordner>" (Muster 2).
PCONFIG="$WI_BASE/config/plugins/$WI_PDIR"
echo "<INFO> Backing up existing config files $PCONFIG/* -> $SICHERUNG/"
if ! { cp -p -r "$PCONFIG/." "$SICHERUNG/" 2>/dev/null && diff -rq "$PCONFIG" "$SICHERUNG" >/dev/null 2>&1; }; then
    echo "<WARNING> Die Konfiguration liess sich nicht vollstaendig sichern ($SICHERUNG)."
    ZS_FEHL="$ZS_FEHL Konfiguration"
fi
# 3.1.23 (Frage 50): die Sicherung der Konfiguration traegt 0600 wie die Konfiguration. Bei einem Update von 3.1.22
# oder frueher kommt sie mit den 0644 des Originals an, und postupgrade.sh spielt sie mit cp -p zurueck.
if [ -f "$SICHERUNG/wolf_ism8i.conf" ]; then
    chmod 600 "$SICHERUNG/wolf_ism8i.conf" 2>/dev/null \
        || echo "<WARNING> Die Rechte der Sicherung $SICHERUNG/wolf_ism8i.conf liessen sich nicht auf 0600 setzen."
fi


# ==== NETZ-EINSTELLUNGEN-UPDATE (automatisch eingefuegt, nicht doppeln) ====
# Zweitschrift NEBEN den Konfigurationsordner, zusaetzlich zur bisherigen
# Sicherung. Grund: der Installer kopiert config/* aus dem Archiv ueber
# config/plugins/<ordner> (plugininstall.pl Zeile 920, cp -r ohne -n;
# nachgemessen 04.09.2026 - in :899 steht der PREINSTALL-Zweig) und
# ueberschreibt dabei die Datei des Nutzers. Bisher haing die Rettung allein
# an postupgrade.sh. Laeuft das aus irgendeinem Grund nicht durch, greift
# jetzt postinstall.sh auf diese Zweitschrift zu - sie liegt ausserhalb des
# ueberschriebenen Ordners und wird vom Installer nicht angefasst.
#
# Nur eine Datei MIT Inhalt wird zur Zweitschrift, und die Meldung sagt, was
# geschah. Bis 3.1.4 genuegte "[ -s ]": eine Konfiguration ohne Inhalt
# ueberschrieb eine gute Zweitschrift, und "angelegt" stand immer da
# (Fall W18).
NETZ_BASE="$WI_BASE"
NETZ_PDIR="$WI_PDIR"
NETZ_CFG="$NETZ_BASE/config/plugins/$NETZ_PDIR"
NETZ_ZWEIT="$NETZ_BASE/config/plugins/$NETZ_PDIR.backup.wolf_ism8i.conf"
if wi_hat_inhalt "$NETZ_CFG/wolf_ism8i.conf"; then
    if zs_hinlegen "$NETZ_CFG/wolf_ism8i.conf" "$NETZ_ZWEIT" 600; then
        echo "<INFO> Zweitschrift der Einstellungen angelegt."
    else
        echo "<WARNING> Die Zweitschrift $NETZ_ZWEIT liess sich nicht anlegen."
        ZS_FEHL="$ZS_FEHL wolf_ism8i.conf"
    fi
else
    echo "<WARNING> $NETZ_CFG/wolf_ism8i.conf fehlt oder traegt keinen Inhalt -"
    echo "<WARNING> die vorhandene Zweitschrift bleibt unveraendert."
fi

# I3 (Durchgang 02.10.2026): eine eigene Zweitschrift fuer die eigene
# Stoercodetabelle, neben dem Konfigurationsordner, mit denselben Rechten
# wie das Original (seit 3.1.22 zs_hinlegen() mit chmod --reference; bis
# dahin stand hier "cp -p", die Kopie trug aber 0600). Gibt es keine eigene Tabelle mehr, faellt eine
# alte Zweitschrift weg (Entscheidung 1: nie einen Bestand aus einem
# frueheren Vorgang einspielen).
WI_CSV_Z="$NETZ_BASE/config/plugins/$NETZ_PDIR.backup.wolf_stoercodes.csv"
if [ -f "$NETZ_CFG/wolf_stoercodes.csv" ]; then
    if zs_hinlegen "$NETZ_CFG/wolf_stoercodes.csv" "$WI_CSV_Z"; then
        echo "<INFO> Zweitschrift der eigenen Stoercodetabelle angelegt."
    else
        echo "<WARNING> Die Zweitschrift $WI_CSV_Z liess sich nicht anlegen."
        ZS_FEHL="$ZS_FEHL wolf_stoercodes.csv"
    fi
elif [ -f "$WI_CSV_Z" ]; then
    rm -f "$WI_CSV_Z" && echo "<INFO> Alte Zweitschrift der Stoercodetabelle entfernt - es gibt keine eigene Tabelle mehr."
fi

zs_schluss
# befehle/ ueberlebt das Update bewusst nicht: die Befehlsbruecke legt den Ordner samt Optionsdatei beim
# Start neu an (Regeln/06, Entscheidung des Hausherrn 15.11.2026). Alles andere im Datenordner traegt der
# Baustein unten ueber das Update.
UPGD_OHNE="befehle"
# [upgrade_daten] Gemeinsamer Baustein (Werkzeuge/gemeinsam/upgrade_daten.sh): den ganzen Datenordner
# [upgrade_daten] neben den Ordner sichern; misslingt das, bricht die Aktualisierung mit Rueckgabe 2 ab.
if [ -f "$(dirname "$0")/upgrade_daten.sh" ] && . "$(dirname "$0")/upgrade_daten.sh"; then
    upgrade_daten_sichern "$UPGD_ORDNER" "$UPGD_WURZEL" || exit 2
else
    echo "<FAIL> Der Baustein upgrade_daten.sh fehlt neben $(basename "$0") - die Aktualisierung wird abgebrochen,"
    echo "<FAIL> die bisherige Fassung bleibt installiert."
    exit 2
fi
exit 0
