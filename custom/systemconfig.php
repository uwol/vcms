<?php

class LibConfig
{
    /** @var string */
    public $mysqlServer = 'localhost';
    /** @var string */
    public $mysqlUser = 'username';
    /** @var string */
    public $mysqlPass = 'password';
    /** @var string */
    public $mysqlDb = 'datenbankname';
    /** @var string */
    public $mysqlPort = '';

    /** @var string */
    public $verbindungName = 'K.St.V. Example';
    /** @var string */
    public $verbindungDachverband = 'KV';

    /** @var string */
    public $verbindungZusatz = '';
    /** @var string */
    public $verbindungStrasse = 'Musterstr. 20';
    /** @var string */
    public $verbindungPlz = '12345';
    /** @var string */
    public $verbindungOrt = 'Musterstadt';
    /** @var string */
    public $verbindungLand = '';
    /** @var string */
    public $verbindungTelefon = '+49 251 123456789';

    /** @var string */
    public $seiteBeschreibung = 'Katholischer Studentenverein Example im Kartellverband katholischer deutscher Studentenvereine (KV) zu Münster (Westf.)';
    /** @var string */
    public $seiteKeywords = 'Studentenverbindung, Universität, Verbindung, Studentenverein, Student';
    /** @var string */
    public $emailInfo = 'kontakt@example.net';
    /** @var string */
    public $emailWebmaster = 'webmaster@example.net';

    /** @var string */
    public $chargenSenior = 'x';
    /** @var string */
    public $chargenJubelSenior = 'x';
    /** @var string */
    public $chargenConsenior = 'vx';
    /** @var string */
    public $chargenScriptor = 'xx';
    /** @var string */
    public $chargenQuaestor = 'xxx';
    /** @var string */
    public $chargenFuchsmajor = 'FM';
    /** @var string */
    public $chargenFuchsmajor2 = 'FM 2';
    /** @var string */
    public $chargenAHVSenior = 'AH-x';
    /** @var string */
    public $chargenAHVConsenior = 'AH-vx';
    /** @var string */
    public $chargenAHVKeilbeauftragter = 'K';
    /** @var string */
    public $chargenAHVScriptor = 'AH-xx';
    /** @var string */
    public $chargenAHVQuaestor = 'AH-xxx';
    /** @var string */
    public $chargenHVVorsitzender = '';
    /** @var string */
    public $chargenHVKassierer = '';
    /** @var string */
    public $chargenArchivar = '';
    /** @var string */
    public $chargenRedaktionswart = 'Red.';
    /** @var string|null */
    public $chargenVOP = 'VOP';
    /** @var string|null */
    public $chargenVVOP = 'VVOP';
    /** @var string|null */
    public $chargenVOPxx = 'VOPxx';
    /** @var string|null */
    public $chargenVOPxxx = 'VOPxxx';
    /** @var string|null */
    public $chargenVOPxxxx = 'VOPxxxx';

    /**
     * Timezone, normally unchanged
     * Valid values at http://www.php.net/manual/de/timezones.php
     */
    /** @var string|null */
    public $timezone = 'Europe/Berlin';

    /**
     * Optional adjustments
     */
    /** @var string */
    public $defaultHome = 'home';

    /*
    * By default the winter semester runs from October to March and the summer semester from April to October.
    * Normally no adjustments are needed; the further description only applies to the following special cases:
    * ONLY IF SEMESTERS SHOULD LIE IN OTHER MONTHS OR SEMESTERS OTHER THAN WS & SS ARE WANTED,
    * The following comment lines can be uncommented to configure which semesters lie in which months:
    *
    * In the example, since year 0 the summer semester (SS) runs from month 4 (April) to month 9 (September) and
    * the winter semester (WS) from month 10 (October) to month 3 (March), and since 2008 the first term (FT)
    * from month 1 (January) to month 6 (June) and the second term (ST) from month 7 (July) to month 12 (December).
    *
    * The example can be modified: further years can be added;
    * Semester prefixes (SS, WS, FT, ST, ...) can be changed, but they may only consist of EXACTLY 2 characters from a-z and A-Z.
    * Each year must also contain EXACTLY 12 months or 12 semester prefixes! Year 0 must be present.
    */
    // var $semestersConfig = array(
    //	0 		=> array('WS', 'WS', 'WS', 'SS', 'SS', 'SS', 'SS', 'SS', 'SS', 'WS', 'WS', 'WS'),
    //	2008 	=> array('FT', 'FT', 'FT', 'FT', 'FT', 'FT', 'ST', 'ST', 'ST', 'ST', 'ST', 'ST')
    // );
}
