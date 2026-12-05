<?php

declare(strict_types=1);

/** General functions */
require_once __DIR__ . '/../libs/_traits.php';

/** Namespaced traits */
use Wilkware\Pollination\DebugHelper;
use Wilkware\Pollination\FormHelper;
use Wilkware\Pollination\VariableHelper;
use Wilkware\Pollination\VersionHelper;

/**
 * CLASS PollenCount
 */
class PollenCount extends IPSModuleStrict
{
    // -------------------------------------------------------------------------
    // Traits
    // -------------------------------------------------------------------------

    use DebugHelper;
    use FormHelper;
    use VariableHelper;
    use VersionHelper;

    // -------------------------------------------------------------------------
    // Constants
    // -------------------------------------------------------------------------

    /** @var string Default sound of push notifications */
    private const NOTIFICATION_SOUND = 'space';

    /** @var int Instance status if the pollen data could not be loaded */
    private const STATUS_FETCH_FAILED = 201;

    /** @var int Timeout of the data request in seconds */
    private const REQUEST_TIMEOUT = 10;

    /** @var int Retry interval in seconds after a failed update */
    private const RETRY_INTERVAL = 3600;

    /** @var array{0:int,1:int} Time of the daily update (hour, minute), the DWD renews the data at 11 o'clock */
    private const UPDATE_TIME = [11, 15];

    /** @var string JSON Data URL */
    private const JSON = 'https://opendata.dwd.de/climate_environment/health/alerts/s31fg.json';

    /**
     * @var array<int,mixed> JPGs (Definition of the media to be created for the pollen calendars, with property name, filename and URL)
     */
    private const JPGS = [
        ['MediaAll',    'All-German pollen calendar (2016–2021)',                      'pollengermany', 'https://www.pollenstiftung.de/fileadmin/_processed_/3/7/csm_PID_Pollenflugkalender_5_0__2016-2021_web_30ddb87d31.jpg'],
        ['MediaNorth',  'Pollen calendar for northern Germany (2016–2021)',            'pollennorth',   'https://www.pollenstiftung.de/fileadmin/_processed_/9/6/csm_Nord_2023_kalendar_2016_2021_fuer_web_75e942a467.jpg'],
        ['MediaEast',   'Pollen calendar for central and eastern Germany (2016–2021)', 'polleneast',    'https://www.pollenstiftung.de/fileadmin/_processed_/6/b/csm_Mitte_2023_kalendar_2016_2021_fuer_web_7cbf4b26cb.jpg'],
        ['MediaSouth',  'Pollen calendar for southern Germany (2016–2021)',            'pollensouth',   'https://www.pollenstiftung.de/fileadmin/_processed_/2/4/csm_Sued_2023_kalendar_2016_2021_fuer_web_4ca05f0198.jpg'],
        ['MediaWest',   'Pollen calendar for western Germany (2016–2021)',             'pollenwest',    'https://www.pollenstiftung.de/fileadmin/_processed_/e/a/csm_West_2023_kalendar_2016_2021_fuer_web_2014e79f08.jpg'],
    ];

    /**
     * @var array<string,string> Pollen (Mapping of property to pollen name)
     */
    private const POLLEN = [
        'ShowRagweed' => 'Ambrosia',
        'ShowMugwort' => 'Beifuss',
        'ShowBirch'   => 'Birke',
        'ShowAlder'   => 'Erle',
        'ShowAsh'     => 'Esche',
        'ShowGrasses' => 'Graeser',
        'ShowHazel'   => 'Hasel',
        'ShowRye'     => 'Roggen',
    ];

    /**
     * @var array<string,string> Pollen names (Mapping of DWD pollen key to translatable name)
     */
    private const POLLEN_NAMES = [
        'Ambrosia' => 'Ragweed',
        'Beifuss'  => 'Mugwort',
        'Birke'    => 'Birch',
        'Erle'     => 'Alder',
        'Esche'    => 'Ash',
        'Graeser'  => 'Grass',
        'Hasel'    => 'Hazel',
        'Roggen'   => 'Rye',
    ];

    /** @var array<int,string> Scale (exposure scale of the DWD, translated for the legend) */
    private const SCALE = [
        0 => 'no exposure', 1 => 'no to low exposure', 2 => 'low exposure', 3 => 'low to medium exposure', 4 => 'medium exposure', 5 => 'medium to high exposure', 6 => 'high exposure'
    ];

    /** @var array<string|int,int> Level (Scale to Level) */
    private const LEVEL = [
        '0' => 0, '0-1' => 1, '1' => 2, '1-2' => 3, '2' => 4, '2-3' => 5, '3' => 6,
    ];

    /** @var array<int,string> Texts of the daily hint per exposure group (1 = low, 2 = moderate, 3 = high) */
    private const EXPOSURE_TEXTS = [
        1 => 'Low exposure from %s.',
        2 => 'Moderate exposure from %s.',
        3 => 'High exposure from %s.',
    ];

    // -------------------------------------------------------------------------
    // Presentations
    // -------------------------------------------------------------------------

    /**
     * @var array<string,mixed> Definition of the date presentation for the visualization (presentation has no icon)
     */
    private const POLLEN_PRESENTATION_DT = [
        'DATE'            => 2,
        'DAY_OF_THE_WEEK' => true,
        'MONTH_TEXT'      => true,
        'PRESENTATION'    => VARIABLE_PRESENTATION_DATE_TIME,
        'TIME'            => 1,
    ];

    /**
     * @var array<string,mixed> States (Bundesländer) presentation for the visualization
     */
    private const POLLEN_PRESENTATION_STATE = [
        'DISPLAY'      => 0,
        'ICON'         => 'flag',
        'LAYOUT'       => 0,
        'OPTIONS'      => '[{"Caption":"Schleswig-Holstein und Hamburg","Color":-1,"IconActive":false,"IconValue":"","Value":10},{"Caption":"Mecklenburg-Vorpommern","Color":-1,"IconActive":false,"IconValue":"","Value":20},{"Caption":"Niedersachsen und Bremen","Color":-1,"IconActive":false,"IconValue":"","Value":30},{"Caption":"Nordrhein-Westfalen","Color":-1,"IconActive":false,"IconValue":"","Value":40},{"Caption":"Brandenburg und Berlin","Color":-1,"IconActive":false,"IconValue":"","Value":50},{"Caption":"Sachsen-Anhalt","Color":-1,"IconActive":false,"IconValue":"","Value":60},{"Caption":"Thüringen","Color":-1,"IconActive":false,"IconValue":"","Value":70},{"Caption":"Sachsen","Color":-1,"IconActive":false,"IconValue":"","Value":80},{"Caption":"Hessen","Color":-1,"IconActive":false,"IconValue":"","Value":90},{"Caption":"Rheinland-Pfalz und Saarland","Color":-1,"IconActive":false,"IconValue":"","Value":100},{"Caption":"Baden-Württemberg","Color":-1,"IconActive":false,"IconValue":"","Value":110},{"Caption":"Bayern","Color":-1,"IconActive":false,"IconValue":"","Value":120}]',
        'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION,
    ];

    /**
     * @var array<int,mixed> Regions (Teilgebiete) presentation for the visualization
     * The presentation is defined for each state, as the regions differ between states. The value of the state variable is used to select the correct presentation for the region variable.
     */
    private const POLLEN_PRESENTATION_REGIONS = [
        10  => ['init' => 11,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Inseln und Marschen","Color":-1,"IconActive":false,"IconValue":"","Value":11},{"Caption":"Geest, Schleswig-Holstein und Hamburg","Color":-1,"IconActive":false,"IconValue":"","Value":12}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        20  => ['init' => -1,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Mecklenburg-Vorpommern","Color":-1,"IconActive":false,"IconValue":"","Value":-1}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        30  => ['init' => 31,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Westl. Niedersachsen/Bremen","Color":-1,"IconActive":false,"IconValue":"","Value":31},{"Caption":"Östl. Niedersachsen","Color":-1,"IconActive":false,"IconValue":"","Value":32}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        40  => ['init' => 41,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Rhein.-Westfäl. Tiefland","Color":-1,"IconActive":false,"IconValue":"","Value":41},{"Caption":"Ostwestfalen","Color":-1,"IconActive":false,"IconValue":"","Value":42},{"Caption":"Mittelgebirge NRW","Color":-1,"IconActive":false,"IconValue":"","Value":43}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        50  => ['init' => -1,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Brandenburg und Berlin","Color":-1,"IconActive":false,"IconValue":"","Value":-1}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        60  => ['init' => 61,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Tiefland Sachsen-Anhalt","Color":-1,"IconActive":false,"IconValue":"","Value":61},{"Caption":"Harz","Color":-1,"IconActive":false,"IconValue":"","Value":62}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        70  => ['init' => 71,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Tiefland Thüringen","Color":-1,"IconActive":false,"IconValue":"","Value":71},{"Caption":"Mittelgebirge Thüringen","Color":-1,"IconActive":false,"IconValue":"","Value":72}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        80  => ['init' => 81,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Tiefland Sachsen","Color":-1,"IconActive":false,"IconValue":"","Value":81},{"Caption":"Mittelgebirge Sachsen","Color":-1,"IconActive":false,"IconValue":"","Value":82}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        90  => ['init' => 91,  'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Nordhessen und hess. Mittelgebirge","Color":-1,"IconActive":false,"IconValue":"","Value":91},{"Caption":"Rhein-Main","Color":-1,"IconActive":false,"IconValue":"","Value":92}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        100 => ['init' => 103, 'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Saarland","Color":-1,"IconActive":false,"IconValue":"","Value":103},{"Caption":"Rhein, Pfalz, Nahe und Mosel","Color":-1,"IconActive":false,"IconValue":"","Value":101},{"Caption":"Mittelgebirgsbereich Rheinland-Pfalz","Color":-1,"IconActive":false,"IconValue":"","Value":102}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        110 => ['init' => 111, 'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Oberrhein und unteres Neckartal","Color":-1,"IconActive":false,"IconValue":"","Value":111},{"Caption":"Hohenlohe/mittlerer Neckar/Oberschwaben","Color":-1,"IconActive":false,"IconValue":"","Value":112},{"Caption":"Mittelgebirge Baden-Württemberg","Color":-1,"IconActive":false,"IconValue":"","Value":113}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
        120 => ['init' => 121, 'template' => ['DISPLAY' => 0, 'ICON' => 'location-dot', 'LAYOUT' => 0, 'OPTIONS' => '[{"Caption":"Allgäu/Oberbayern/Bay. Wald","Color":-1,"IconActive":false,"IconValue":"","Value":121},{"Caption":"Donauniederungen","Color":-1,"IconActive":false,"IconValue":"","Value":122},{"Caption":"Bayern n. der Donau, o. Bayr. Wald, o. Mainfranken","Color":-1,"IconActive":false,"IconValue":"","Value":123},{"Caption":"Mainfranken","Color":-1,"IconActive":false,"IconValue":"","Value":124}]', 'PRESENTATION' => VARIABLE_PRESENTATION_ENUMERATION]],
    ];

    /**
     * @var array<string,mixed> Days presentation for the visualization
     */
    private const POLLEN_PRESENTATION_DAYS = [
        'CUSTOM_GRADIENT'     => '[]',
        'DECIMAL_SEPARATOR'   => 'Client',
        'DIGITS'              => 0,
        'GRADIENT_TYPE'       => 0,
        'ICON'                => 'Calendar',
        'INTERVALS'           => '[]',
        'INTERVALS_ACTIVE'    => false,
        'MAX'                 => 3,
        'MIN'                 => 1,
        'PERCENTAGE'          => false,
        'PREFIX'              => '',
        'PRESENTATION'        => VARIABLE_PRESENTATION_SLIDER,
        'STEP_SIZE'           => 1.0,
        'SUFFIX'              => '',
        'THOUSANDS_SEPARATOR' => '',
        'USAGE_TYPE'          => 5,
    ];

    /**
     * @var array<string,mixed> Hint presentation for the visualization
     */
    private const POLLEN_PRESENTATION_HINT = [
        'ICON'         => 'message-dots',
        'PRESENTATION' => VARIABLE_PRESENTATION_VALUE_PRESENTATION,
    ];

    // -------------------------------------------------------------------------
    // Methods
    // -------------------------------------------------------------------------

    /**
     * In contrast to Construct, this function is called only once when creating the instance and starting Symcon.
     * Therefore, status variables and module properties which the module requires permanently should be created here.
     *
     * @return void
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();

        // Pollen Risk Index
        $this->RegisterAttributeString('IndexInfo', '[]');

        // Pollen calendar media
        $this->RegisterPropertyBoolean('MediaAll', false);
        $this->RegisterPropertyBoolean('MediaNorth', false);
        $this->RegisterPropertyBoolean('MediaEast', false);
        $this->RegisterPropertyBoolean('MediaSouth', false);
        $this->RegisterPropertyBoolean('MediaWest', false);

        // Visualisation
        $this->RegisterPropertyBoolean('ShowRagweed', true);
        $this->RegisterPropertyBoolean('ShowMugwort', true);
        $this->RegisterPropertyBoolean('ShowBirch', true);
        $this->RegisterPropertyBoolean('ShowAlder', true);
        $this->RegisterPropertyBoolean('ShowAsh', true);
        $this->RegisterPropertyBoolean('ShowGrasses', true);
        $this->RegisterPropertyBoolean('ShowHazel', true);
        $this->RegisterPropertyBoolean('ShowRye', true);
        $this->RegisterPropertyBoolean('ShowFooter', true);

        // Message management
        $this->RegisterPropertyInteger('DashboardMessage', 0);
        $this->RegisterPropertyInteger('DashboardLevel', 4);
        $this->RegisterPropertyInteger('NotificationMessage', 0);
        $this->RegisterPropertyInteger('NotificationLevel', 4);
        $this->RegisterPropertyString('NotificationSound', self::NOTIFICATION_SOUND);
        $this->RegisterPropertyInteger('InstanceVisualization', 1);
        $this->RegisterPropertyInteger('ScriptMessage', 1);
        $this->RegisterPropertyString('MessageKey', '');

        // Settings
        $this->RegisterPropertyBoolean('CreateHint', true);

        // Register daily update timer
        $this->RegisterTimer('PollenUpdate', 0, 'POLLEN_Update(' . $this->InstanceID . ');');

        // Set visualization type to 1, as we want to offer HTML
        $this->SetVisualizationType(1);
    }

    /**
     * The content can be overwritten in order to transfer a self-created configuration page.
     * This way, content can be generated dynamically.
     * In this case, the "form.json" on the file system is completely ignored.
     *
     * @return string Content of the configuration page.
     */
    public function GetConfigurationForm(): string
    {
        // Get Form
        $form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);

        // Version
        $ins = IPS_GetInstance($this->InstanceID);
        $mod = IPS_GetModule($ins['ModuleInfo']['ModuleID']);
        $lib = IPS_GetLibrary($mod['LibraryID']);
        $version = sprintf('v%s.%d', $lib['Version'], $lib['Build']);
        $this->ModifyFormElement($form['actions'], 'Version', function (array &$element) use ($version): void
        {
            $element['caption'] = $version;
        });

        return json_encode($form);
    }

    /**
     * Is executed when "Apply" is pressed on the configuration page and immediately after the instance has been created.
     *
     * @return void
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();

        //Delete all references in order to readd them
        foreach ($this->GetReferenceList() as $referenceID) {
            $this->UnregisterReference($referenceID);
        }

        //Register references
        $script = $this->ReadPropertyInteger('ScriptMessage');
        if (IPS_ScriptExists($script)) {
            $this->RegisterReference($script);
        }
        $visu = $this->ReadPropertyInteger('InstanceVisualization');
        if (IPS_InstanceExists($visu)) {
            $this->RegisterReference($visu);
        }

        // Images
        foreach (self::JPGS as $jpg) {
            if ($this->ReadPropertyBoolean($jpg[0])) {
                $this->MaintainMediaImage($jpg[0], $this->Translate($jpg[1]), $jpg[2], $jpg[3]);
            } else {
                $mid = @$this->GetIDForIdent($jpg[0]);
                if ($mid && IPS_MediaExists($mid)) {
                    IPS_DeleteMedia($mid, true);
                }
            }
        }

        // Update Variables
        $exists = IPS_VariableExists((int) @$this->GetIDForIdent('LastUpdate'));
        $this->RegisterVariableInteger('LastUpdate', $this->Translate('Last update'), self::POLLEN_PRESENTATION_DT, 1);
        if (!$exists) {
            IPS_SetIcon($this->GetIDForIdent('LastUpdate'), 'Calendar');
        }
        $exists = IPS_VariableExists((int) @$this->GetIDForIdent('NextUpdate'));
        $this->RegisterVariableInteger('NextUpdate', $this->Translate('Next update'), self::POLLEN_PRESENTATION_DT, 2);
        if (!$exists) {
            IPS_SetIcon($this->GetIDForIdent('NextUpdate'), 'Calendar');
        }

        // State, region and days + initial values
        $state = 10;
        $exists = IPS_VariableExists((int) @$this->GetIDForIdent('State'));
        $this->RegisterVariableInteger('State', $this->Translate('State'), self::POLLEN_PRESENTATION_STATE, 3);
        if (!$exists) {
            $this->SetValueInteger('State', $state);
        } else {
            $state = $this->GetValue('State');
        }
        if (!isset(self::POLLEN_PRESENTATION_REGIONS[$state])) {
            $state = 10;
        }
        $exists = IPS_VariableExists((int) @$this->GetIDForIdent('Region'));
        $this->RegisterVariableInteger('Region', $this->Translate('Region'), self::POLLEN_PRESENTATION_REGIONS[$state]['template'], 4);
        if (!$exists) {
            $this->SetValueInteger('Region', self::POLLEN_PRESENTATION_REGIONS[$state]['init']);
        }
        $exists = IPS_VariableExists((int) @$this->GetIDForIdent('Days'));
        $this->RegisterVariableInteger('Days', $this->Translate('Days'), self::POLLEN_PRESENTATION_DAYS, 5);
        if (!$exists) {
            $this->SetValueInteger('Days', 2);
        }
        // Enable actions for variables
        $this->EnableAction('State');
        $this->EnableAction('Region');
        $this->EnableAction('Days');

        // Daily hint
        $hint = $this->ReadPropertyBoolean('CreateHint');
        $this->MaintainVariable('Hint', $this->Translate('Daily Note'), VARIABLETYPE_STRING, self::POLLEN_PRESENTATION_HINT, 6, $hint);

        // Daily update timer
        $this->SetUpdateTimer();

        // All okay
        $this->SetStatus(102);

        // Load data immediately (without notifications), at system start only after the kernel is ready
        if (IPS_GetKernelRunlevel() == KR_READY) {
            // A failed request does not update the tile, but changed tile settings must be shown
            if (!$this->Refresh(false)) {
                $this->UpdateVisualizationValue($this->GetFullUpdateMessage());
            }
        } else {
            $this->RegisterMessage(0, IPS_KERNELSTARTED);
        }
    }

    /**
     * The content of the function can be overwritten in order to carry out own reactions to certain messages.
     * The function is only called for registered MessageIDs/SenderIDs combinations.
     *
     * @param int $timestamp Continuous counter timestamp
     * @param int $sender Sender ID
     * @param int $message ID of the message
     * @param array<mixed> $data Data of the message
     * @return void
     */
    public function MessageSink(int $timestamp, int $sender, int $message, array $data): void
    {
        if ($message == IPS_KERNELSTARTED) {
            $this->UnregisterMessage(0, IPS_KERNELSTARTED);
            $this->Refresh(false);
        }
    }

    /**
     * Is called when, for example, a button is clicked in the visualization.
     *
     * @param string $ident Ident of the variable
     * @param mixed $value The value to be set
     * @return void
     */
    public function RequestAction(string $ident, mixed $value): void
    {
        // Debug output
        $this->LogDebug(__FUNCTION__, $ident . ' => ' . $value);
        $value = (int) $value;
        switch ($ident) {
            case 'State':
                if (!isset(self::POLLEN_PRESENTATION_REGIONS[$value])) {
                    $this->LogDebug(__FUNCTION__, 'Invalid state: ' . $value);
                    return;
                }
                $this->SetValueInteger($ident, $value);
                $this->RegisterVariableInteger('Region', $this->Translate('Region'), self::POLLEN_PRESENTATION_REGIONS[$value]['template'], 4);
                // Always select the first region of the state
                $this->SetValueInteger('Region', self::POLLEN_PRESENTATION_REGIONS[$value]['init']);
                $this->Refresh(false);
                break;
            case 'Region':
                if (!in_array($value, $this->GetRegionValues((int) $this->GetValue('State')), true)) {
                    $this->LogDebug(__FUNCTION__, 'Invalid region: ' . $value);
                    return;
                }
                $this->SetValueInteger($ident, $value);
                $this->Refresh(false);
                break;
            case 'Days':
                if (($value < 1) || ($value > 3)) {
                    $this->LogDebug(__FUNCTION__, 'Invalid days: ' . $value);
                    return;
                }
                $this->SetValueInteger($ident, $value);
                break;
            default:
                $this->LogDebug(__FUNCTION__, 'Unknown ident: ' . $ident);
                return;
        }
        $this->UpdateVisualizationValue($this->GetFullUpdateMessage());
    }

    /**
     * If the HTML-SDK is to be used, this function must be overwritten in order to return the HTML content.
     *
     * @return string Initial display of a representation via HTML SDK
     */
    public function GetVisualizationTile(): string
    {
        // Set the values when loading, analogous to changes at runtime (json_encode quotes the JSON string for JS)
        $initialHandling = '<script>handleMessage(' . json_encode($this->GetFullUpdateMessage()) . ');</script>';
        // Static HTML from file, handleMessage is defined there
        $module = file_get_contents(__DIR__ . '/module.html');
        return $module . $initialHandling;
    }

    /**
     * This function will be available automatically after the module is imported with the module control.
     * Using the custom prefix this function will be callable from PHP and JSON-RPC through:.
     *
     * POLLEN_Update($id);
     *
     * @return void
     */
    public function Update(): void
    {
        if ($this->Refresh(true)) {
            $this->SetUpdateTimer();
        } else {
            // Try again later, otherwise the data of the day would be missing until tomorrow
            $this->SetTimerInterval('PollenUpdate', self::RETRY_INTERVAL * 1000);
        }
    }

    /**
     * This function will be available automatically after the module is imported with the module control.
     * Using the custom prefix this function will be callable from PHP and JSON-RPC through:.
     *
     * POLLEN_IndexInfo($id);
     *
     * @return string JSON encoded array with index information, last and next update time.
     */
    public function IndexInfo(): string
    {
        $index = $this->FetchIndex();
        if ($index === null) {
            $this->LogMessage($this->Translate('Error while reading the DWD pollen danger index!'), KL_ERROR);
            return '[]';
        }
        return json_encode($index);
    }

    /**
     * Loads the current pollen data, updates the variables and the tile and sends the notifications.
     *
     * @param bool $notify Send notifications (dashboard and visualization)
     * @return bool True if the data could be loaded
     */
    private function Refresh(bool $notify): bool
    {
        $data = $this->FetchIndex();
        // A failed request keeps the last known data
        if ($data === null) {
            if ($this->GetStatus() != self::STATUS_FETCH_FAILED) {
                $this->LogMessage($this->Translate('Pollen data could not be loaded, the last known data is displayed.'), KL_WARNING);
                $this->SetStatus(self::STATUS_FETCH_FAILED);
            }
            return false;
        }
        if ($this->GetStatus() == self::STATUS_FETCH_FAILED) {
            $this->LogMessage($this->Translate('Pollen data could be loaded again.'), KL_MESSAGE);
            $this->SetStatus(102);
        }
        // Last Update
        if (isset($data['last'])) {
            $this->SetValueInteger('LastUpdate', $data['last']);
        }
        // Next Update
        if (isset($data['next'])) {
            $this->SetValueInteger('NextUpdate', $data['next']);
        }
        if (isset($data['index'])) {
            // analyse index
            $info = $this->BuildText($data['index']);
            // Daily hint ?
            if ($this->ReadPropertyBoolean('CreateHint')) {
                $this->SetValueString('Hint', $info['TEXT']);
            }
            // Messages
            if ($notify) {
                $this->SendNotifications($info['TEXT'], $info['LEVEL']);
            }
            // Save index info for visualization
            $this->WriteAttributeString('IndexInfo', json_encode($data));
            $this->UpdateVisualizationValue($this->GetFullUpdateMessage());
        } else {
            $this->LogDebug(__FUNCTION__, 'No index data for the selected region.');
        }
        return true;
    }

    /**
     * Requests the pollen danger index of the selected region from the DWD.
     *
     * @return array<string,mixed>|null Index information, last and next update time; null if the request failed or the response is invalid.
     */
    private function FetchIndex(): ?array
    {
        $context = stream_context_create(['http' => ['timeout' => self::REQUEST_TIMEOUT]]);
        // Errors are handled via the return value
        $json = @file_get_contents(self::JSON, false, $context);
        if (($json === false) || ($json === '')) {
            $this->LogDebug(__FUNCTION__, 'ERROR LOAD DATA');
            return null;
        }
        $data = json_decode($json, true);
        if (!is_array($data) || !isset($data['content']) || !is_array($data['content'])) {
            $this->LogDebug(__FUNCTION__, 'ERROR INVALID DATA');
            return null;
        }
        $index = [];
        // Last Update
        if (isset($data['last_update'])) {
            $index['last'] = (int) strtotime(str_replace(' Uhr', '', $data['last_update']));
        } else {
            $this->LogMessage($this->Translate('Error reading the last update!'), KL_WARNING);
        }
        // Next Update
        if (isset($data['next_update'])) {
            $index['next'] = (int) strtotime(str_replace(' Uhr', '', $data['next_update']));
        } else {
            $this->LogMessage($this->Translate('Error reading the next update!'), KL_WARNING);
        }
        // Legend
        $index['legend'] = array_map(fn (string $text): string => $this->Translate($text), self::SCALE);
        // Collect index data of the selected region
        $state = $this->GetValue('State');
        $region = $this->GetValue('Region');
        foreach ($data['content'] as $content) {
            if (($content['region_id'] == $state) && ($content['partregion_id'] == $region)) {
                $pollination = [];
                foreach ($content['Pollen'] as $key => $value) {
                    $pollination[$key] = [
                        self::LEVEL[$value['today']] ?? 0,
                        self::LEVEL[$value['tomorrow']] ?? 0,
                        self::LEVEL[$value['dayafter_to']] ?? 0,
                    ];
                }
                // sort by key
                ksort($pollination);
                $index['index'] = $pollination;
                break;
            }
        }
        $this->LogDebug(__FUNCTION__, $index);
        return $index;
    }

    /**
     * Sends the daily hint to the message script and the visualization.
     *
     * @param string $text Daily hint
     * @param int $level Maximum level of today
     * @return void
     */
    private function SendNotifications(string $text, int $level): void
    {
        // send to dashboard
        $script = $this->ReadPropertyInteger('ScriptMessage');
        if ($this->ReadPropertyInteger('DashboardMessage') && IPS_ScriptExists($script)) {
            // Older message scripts ignore the key, so it is only passed if configured
            $key = $this->ReadPropertyString('MessageKey');
            if ($level >= $this->ReadPropertyInteger('DashboardLevel')) {
                $params = ['action' => 'add', 'text' => $text, 'removable' => true, 'type' => 2, 'image' => 'wheat-awn-circle-exclamation'];
                if ($key !== '') {
                    $params['key'] = $key;
                }
                IPS_RunScriptWaitEx($script, $params);
            } elseif ($key !== '') {
                // The message of a previous day must not stay when the level falls below the threshold
                IPS_RunScriptWaitEx($script, ['action' => 'remove', 'key' => $key]);
            }
        }
        // send to visualization
        if ($this->ReadPropertyInteger('NotificationMessage') && ($level >= $this->ReadPropertyInteger('NotificationLevel'))) {
            $visu = $this->ReadPropertyInteger('InstanceVisualization');
            $sound = $this->ReadPropertyString('NotificationSound');
            if ($this->IsWebFrontVisuInstance($visu)) {
                WFC_PushNotification($visu, $this->Translate('Pollen Count'), $text, $sound, 0);
            }
            if ($this->IsTileVisuInstance($visu)) {
                VISU_PostNotificationEx($visu, $this->Translate('Pollen Count'), $text, 'wheat-awn-circle-exclamation', $sound, $this->InstanceID);
            }
        }
    }

    /**
     * Sets the timer to the next daily update (today if still ahead, otherwise tomorrow).
     *
     * @return void
     */
    private function SetUpdateTimer(): void
    {
        $now = time();
        $next = mktime(self::UPDATE_TIME[0], self::UPDATE_TIME[1], 0);
        if ($next <= $now) {
            $next = mktime(self::UPDATE_TIME[0], self::UPDATE_TIME[1], 0, (int) date('n'), (int) date('j') + 1);
        }
        $this->SetTimerInterval('PollenUpdate', ($next - $now) * 1000);
    }

    /**
     * Returns the valid region values of a state.
     *
     * @param int $state State value
     * @return array<int,int> Region values
     */
    private function GetRegionValues(int $state): array
    {
        if (!isset(self::POLLEN_PRESENTATION_REGIONS[$state])) {
            return [];
        }
        $options = json_decode(self::POLLEN_PRESENTATION_REGIONS[$state]['template']['OPTIONS'], true);
        return array_map('intval', array_column($options, 'Value'));
    }

    /**
     * Generate a message that updates all elements in the HTML display.
     *
     * @return string JSON encoded message information
     */
    private function GetFullUpdateMessage(): string
    {
        $result = ['id' => $this->InstanceID];

        $json = $this->ReadAttributeString('IndexInfo');
        $data = json_decode($json, true);

        if (isset($data['index'])) {
            $index = $data['index'];

            $days = $this->GetValue('Days');
            // Clean up days
            foreach ($index as &$value) {
                if ($days == 1) {
                    unset($value[1], $value[2]);
                } elseif ($days == 2) {
                    unset($value[2]);
                }
            }
            unset($value);

            // Clean up pollen
            foreach (self::POLLEN as $key => $value) {
                if (!$this->ReadPropertyBoolean($key)) {
                    unset($index[$value]);
                }
            }

            // Data
            $result['update'] = $data['last'] ?? 0;
            $result['index'] = $index;
            $result['footer'] = $this->ReadPropertyBoolean('ShowFooter');
        } else {
            $this->LogDebug(__FUNCTION__, 'No index data available');
        }
        $this->LogDebug(__FUNCTION__, $result);
        return json_encode($result);
    }

    /**
     * This function creates the textual summary of the forecast for today.
     *
     * @param array<string,mixed> $pollination Array of pollen count dates.
     * @return array{TEXT:string,LEVEL:int} Array with text and maximum level.
     */
    private function BuildText(array $pollination): array
    {
        // Pollen names per exposure group (1 = low, 2 = moderate, 3 = high)
        $groups = [1 => [], 2 => [], 3 => []];
        $max = 0;
        foreach ($pollination as $key => $value) {
            $level = (int) $value[0];
            $max = max($max, $level);
            if ($level < 1) {
                continue;
            }
            // Level 1-2 = low, 3-4 = moderate, 5-6 = high
            $group = min(3, intdiv($level + 1, 2));
            $groups[$group][] = $this->Translate(self::POLLEN_NAMES[$key] ?? $key);
        }
        $texts = [];
        foreach ($groups as $group => $names) {
            if (!empty($names)) {
                $texts[] = sprintf($this->Translate(self::EXPOSURE_TEXTS[$group]), implode(', ', $names));
            }
        }
        $text = empty($texts) ? $this->Translate('No exposure.') : implode(' ', $texts);
        return ['TEXT' => $text, 'LEVEL' => $max];
    }

    /**
     * Creates the media image of a pollen calendar and loads its content once.
     *
     * @param string $ident Ident
     * @param string $name Name
     * @param string $filename Image file name (without extension)
     * @param string $url Download URL of the image
     * @return void
     */
    private function MaintainMediaImage(string $ident, string $name, string $filename, string $url): void
    {
        $mid = @$this->GetIDForIdent($ident);
        if (!$mid || !IPS_MediaExists($mid)) {
            $mid = IPS_CreateMedia(MEDIATYPE_IMAGE);
            IPS_SetParent($mid, $this->InstanceID);
            IPS_SetIdent($mid, $ident);
            IPS_SetMediaCached($mid, false);
            IPS_SetMediaFile($mid, IPS_GetKernelDir() . 'media' . DIRECTORY_SEPARATOR . $filename . '.jpg', false);
            IPS_SetName($mid, $name);
        } elseif (IPS_GetMedia($mid)['MediaIsAvailable']) {
            // The calendars are static, so they are only downloaded once
            return;
        }
        // Not at system start, the content is loaded with the next apply
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        $context = stream_context_create(['http' => ['timeout' => self::REQUEST_TIMEOUT]]);
        // Errors are handled via the return value
        $content = @file_get_contents($url, false, $context);
        if (($content === false) || ($content === '')) {
            $this->LogMessage(sprintf($this->Translate('Pollen calendar could not be loaded: %s'), $name), KL_WARNING);
            return;
        }
        IPS_SetMediaContent($mid, base64_encode($content));
        IPS_SendMediaEvent($mid);
    }
}
