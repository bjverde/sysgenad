<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 8.0+
 */

/**
 * Gera o Dashboard Inicial (WelcomeView.php / DashboardView.php) com cards de contagem
 * (<Model>::count()) e atalhos diretos para as listagens (<Model>FormList).
 */
class TCreateDashboard extends TCreateFileContent
{
    private $listTableNames = [];
    private $className = 'WelcomeView';
    private $maxCards = 8;

    private static $cardPalette = [
        ['color' => '#3B82F6', 'icon' => 'fas fa-table'],
        ['color' => '#10B981', 'icon' => 'fas fa-database'],
        ['color' => '#F59E0B', 'icon' => 'fas fa-layer-group'],
        ['color' => '#8B5CF6', 'icon' => 'fas fa-cubes'],
        ['color' => '#06B6D4', 'icon' => 'fas fa-chart-bar'],
        ['color' => '#EF4444', 'icon' => 'fas fa-clipboard-list'],
        ['color' => '#EC4899', 'icon' => 'fas fa-folder-open'],
        ['color' => '#14B8A6', 'icon' => 'fas fa-list-alt'],
    ];

    public function __construct($className = 'WelcomeView')
    {
        parent::__construct();
        $this->setClassName($className);
        $path = TGeneratorHelper::getPathNewSystem().DS.'app'.DS.'control';
        $this->setFilePath($path);
    }
    //--------------------------------------------------------------------------------------
    public function setClassName($className)
    {
        $this->className = !empty($className) ? (string) $className : 'WelcomeView';
        $this->setFileName($this->className.'.php');
    }
    public function getClassName()
    {
        return $this->className;
    }
    //--------------------------------------------------------------------------------------
    public function setMaxCards($maxCards)
    {
        $this->maxCards = max(1, (int) $maxCards);
    }
    public function getMaxCards()
    {
        return $this->maxCards;
    }
    //--------------------------------------------------------------------------------------
    public function setListTableNames($listTableNames)
    {
        TGeneratorHelper::validateListTableNames($listTableNames);
        $this->listTableNames = $listTableNames;
    }
    public function getListTableNames()
    {
        return $this->listTableNames;
    }
    //--------------------------------------------------------------------------------------
    /**
     * Retorna as entidades (tabelas comuns) que comporão os cards do dashboard.
     *
     * @return array<int, array{table: string, model: string, listClass: string, label: string, color: string, icon: string}>
     */
    public function getDashboardEntities()
    {
        $entities = [];
        if (empty($this->listTableNames['TABLE_NAME']) || !is_array($this->listTableNames['TABLE_NAME'])) {
            return $entities;
        }

        $useEasyLabel = (TSysgenSession::getValue('EASYLABEL') === 'Y');
        $paletteCount = count(self::$cardPalette);

        foreach ($this->listTableNames['TABLE_NAME'] as $key => $table) {
            if (count($entities) >= $this->maxCards) {
                break;
            }
            $tableType = strtoupper((string) ($this->listTableNames['TABLE_TYPE'][$key] ?? TableInfo::TB_TYPE_TABLE));
            if ($tableType !== TableInfo::TB_TYPE_TABLE) {
                continue;
            }

            $modelClass = TGeneratorHelper::toPascalCase($table);
            $label = $useEasyLabel ? EasyLabel::convertLabel($table, null) : $modelClass;
            $style = self::$cardPalette[count($entities) % $paletteCount];

            $entities[] = [
                'table'     => strtolower((string) $table),
                'model'     => $modelClass,
                'listClass' => $modelClass.'FormList',
                'label'     => $label,
                'color'     => $style['color'],
                'icon'      => $style['icon'],
            ];
        }

        return $entities;
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $entities   = $this->getDashboardEntities();
        $sysName    = (string) TSysgenSession::getValue('GEN_SYSTEM_NAME');
        $sysVersion = (string) TSysgenSession::getValue('GEN_SYSTEM_VERSION');
        $safeTitle  = addslashes($sysName !== '' ? $sysName : TGeneratorHelper::getGenSystemAcronym());
        $safeVer    = addslashes($sysVersion !== '' ? $sysVersion : '1.0.0');

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addBlankLine();
        $this->addLine('class '.$this->className.' extends TPage');
        $this->addLine('{');
        $this->addLine(ESP.'private static $database = \'maindatabase\';');
        $this->addBlankLine();
        $this->addLine(ESP.'public function __construct()');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'parent::__construct();');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$vbox = new TVBox;');
        $this->addLine(ESP.ESP.'$vbox->style = \'width: 100%\';');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$header = new TElement(\'div\');');
        $this->addLine(ESP.ESP.'$header->class = \'mb-3\';');
        $this->addLine(ESP.ESP.'$header->add(\'<h3 class="mb-0">'.$safeTitle.' <small class="text-muted">v'.$safeVer.'</small></h3>\');');
        $this->addLine(ESP.ESP.'$vbox->add($header);');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$row = new TElement(\'div\');');
        $this->addLine(ESP.ESP.'$row->class = \'row\';');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'try {');
        $this->addLine(ESP.ESP.ESP.'TTransaction::openFake(self::$database);');
        $this->addBlankLine();

        foreach ($entities as $entity) {
            $varCount = '$count_'.$entity['table'];
            $safeLabel = addslashes($entity['label']);
            $this->addLine(ESP.ESP.ESP.$varCount.' = '.$entity['model'].'::count();');
            $this->addLine(ESP.ESP.ESP.'$row->add($this->createIndicatorCard(\''.$safeLabel.'\', '.$varCount.', \''.$entity['icon'].'\', \''.$entity['color'].'\', \''.$entity['listClass'].'\'));');
        }

        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'TTransaction::close();');
        $this->addLine(ESP.ESP.'} catch (Exception $e) {');
        $this->addLine(ESP.ESP.ESP.'new TMessage(\'error\', $e->getMessage());');
        $this->addLine(ESP.ESP.ESP.'TTransaction::rollback();');
        $this->addLine(ESP.ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$vbox->add($row);');
        $this->addLine(ESP.ESP.'parent::add($vbox);');
        $this->addLine(ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.'private function createIndicatorCard($title, $value, $icon, $color, $targetClass)');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'$col = new TElement(\'div\');');
        $this->addLine(ESP.ESP.'$col->class = \'col-md-3 col-sm-6 mb-3\';');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$link = new TElement(\'a\');');
        $this->addLine(ESP.ESP.'$link->href = \'index.php?class=\' . $targetClass;');
        $this->addLine(ESP.ESP.'$link->generator = \'adianti\';');
        $this->addLine(ESP.ESP.'$link->style = \'text-decoration: none; color: inherit;\';');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$card = new TElement(\'div\');');
        $this->addLine(ESP.ESP.'$card->class = \'card shadow-sm h-100\';');
        $this->addLine(ESP.ESP.'$card->style = \'border-left: 4px solid \' . $color . \';\';');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$body = new TElement(\'div\');');
        $this->addLine(ESP.ESP.'$body->class = \'card-body d-flex justify-content-between align-items-center\';');
        $this->addLine(ESP.ESP.'$body->add(\'<div><div class="text-muted small">\' . htmlspecialchars($title) . \'</div><div class="h3 mb-0">\' . number_format((int) $value, 0, \',\', \'.\') . \'</div></div>\');');
        $this->addLine(ESP.ESP.'$body->add(\'<i class="\' . $icon . \' fa-2x" style="color:\' . $color . \'; opacity: 0.85;"></i>\');');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$card->add($body);');
        $this->addLine(ESP.ESP.'$link->add($card);');
        $this->addLine(ESP.ESP.'$col->add($link);');
        $this->addLine(ESP.ESP.'return $col;');
        $this->addLine(ESP.'}');
        $this->addLine('}');

        return $this->showContent($print);
    }
}
