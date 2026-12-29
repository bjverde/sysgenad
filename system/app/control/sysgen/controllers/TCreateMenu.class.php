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

class TCreateMenu extends TCreateFileContent
{
    private $listTableNames;

    public function __construct()
    {
        parent::__construct();
        $this->setFileName('menu.xml');
        $path = TGeneratorHelper::getPathNewSystem().DS;
        $this->setFilePath($path);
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
    protected function getIconByTableType($tableTypeObj)
    {
        if ($tableTypeObj == TableInfo::TB_TYPE_VIEW) {
            return 'fas:eye fa-fw';
        }
        if ($tableTypeObj == TableInfo::TB_TYPE_PROCEDURE) {
            return 'fas:cogs fa-fw';
        }
        return 'fas:table fa-fw';
    }
    //--------------------------------------------------------------------------------------
    protected function formatMenuLabel($table)
    {
        if (TSysgenSession::getValue('EASYLABEL') === 'Y') {
            return EasyLabel::convertLabel($table, null);
        }
        return $table;
    }
    //--------------------------------------------------------------------------------------
    /**
     * Inclui os itens de menu conforme o tableType (padrão adianti-menuxml).
     *
     * @param string $ESP - quantidade inicial de espaço
     * @param string $tableTypeObj - TableInfo::TB_TYPE_TABLE | TB_TYPE_VIEW | TB_TYPE_PROCEDURE
     * @return void
     */
    public function addBasicMenuItems($ESP, $tableTypeObj)
    {
        $listTableNames = $this->listTableNames['TABLE_NAME'];
        $icon = $this->getIconByTableType($tableTypeObj);
        foreach ($listTableNames as $key => $table) {
            $tableType = strtoupper($this->listTableNames['TABLE_TYPE'][$key]);
            if ($tableTypeObj == $tableType) {
                $label = $this->formatMenuLabel($table);
                $this->addLine($ESP.ESP."<menuitem label='".$label."'>");
                $this->addLine($ESP.ESP.ESP.'<icon>'.$icon.'</icon>');
                if ($tableTypeObj == TableInfo::TB_TYPE_PROCEDURE) {
                    $this->addLine($ESP.ESP.ESP.'<action>'.TGeneratorHelper::toPascalCase($table).'Form</action>');
                } else {
                    $this->addLine($ESP.ESP.ESP.'<action>'.TGeneratorHelper::toPascalCase($table).'FormList</action>');
                }
                $this->addLine($ESP.ESP.'</menuitem>');
            }
        }
    }
    //--------------------------------------------------------------------------------------
    public function typeTableExist($tableType)
    {
        $listTableType = $this->listTableNames['TABLE_TYPE'];
        $result = array_search($tableType, $listTableType);
        if ($result === false || $result === '') {
            return false;
        }
        return true;
    }
    //--------------------------------------------------------------------------------------
    public function addBasicMenuCruds()
    {
        $tableType = TableInfo::TB_TYPE_TABLE;
        if ($this->typeTableExist($tableType)) {
            $this->addLine(ESP."<menuitem label='_t{Cruds}'>");
            $this->addLine(ESP.ESP.'<icon>fas:folder-open fa-fw #3B82F6</icon>');
            $this->addLine(ESP.ESP.'<menu>');
            $this->addBasicMenuItems(ESP.ESP, $tableType);
            $this->addLine(ESP.ESP.'</menu>');
            $this->addLine(ESP.'</menuitem>');
        }
    }
    //--------------------------------------------------------------------------------------
    public function addBasicMenuViews()
    {
        $tableType = TableInfo::TB_TYPE_VIEW;
        if ($this->typeTableExist($tableType)) {
            $this->addLine(ESP."<menuitem label='_t{Views}'>");
            $this->addLine(ESP.ESP.'<icon>fas:eye fa-fw #10B981</icon>');
            $this->addLine(ESP.ESP.'<menu>');
            $this->addBasicMenuItems(ESP.ESP, $tableType);
            $this->addLine(ESP.ESP.'</menu>');
            $this->addLine(ESP.'</menuitem>');
        }
    }
    //--------------------------------------------------------------------------------------
    public function addBasicMenuProcedure()
    {
        $tableType = TableInfo::TB_TYPE_PROCEDURE;
        if ($this->typeTableExist($tableType)) {
            $this->addLine(ESP."<menuitem label='_t{Procedures}'>");
            $this->addLine(ESP.ESP.'<icon>fas:cogs fa-fw #F59E0B</icon>');
            $this->addLine(ESP.ESP.'<menu>');
            $this->addBasicMenuItems(ESP.ESP, $tableType);
            $this->addLine(ESP.ESP.'</menu>');
            $this->addLine(ESP.'</menuitem>');
        }
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $this->setLinesArrayBranco();
        $this->addLine('<menu>');
        $this->addBasicMenuCruds();
        $this->addBlankLine();
        $this->addBasicMenuViews();
        $this->addBlankLine();
        $this->addBasicMenuProcedure();
        $this->addLine('</menu>');
        if ($print) {
            echo $this->getLinesString();
        } else {
            return $this->getLinesString();
        }
    }
    //--------------------------------------------------------------------------------------
    /**
     * Gera o conteúdo de menu-top.xml (atalhos na barra superior conforme adianti-menuxml).
     *
     * @param bool $print
     * @param int  $maxShortcuts
     * @return string|void
     */
    public function showMenuTop($print = false, $maxShortcuts = 5)
    {
        $lines = [];
        $lines[] = '<menu>';
        $lines[] = ESP."<menuitem label='_t{Home}'>";
        $lines[] = ESP.ESP.'<icon>fas:home fa-fw</icon>';
        $lines[] = ESP.ESP.'<action>WelcomeView</action>';
        $lines[] = ESP.ESP."<title>_t{Home}</title>";
        $lines[] = ESP.ESP.'<mobile>N</mobile>';
        $lines[] = ESP.'</menuitem>';

        if (!empty($this->listTableNames['TABLE_NAME']) && is_array($this->listTableNames['TABLE_NAME'])) {
            $count = 0;
            foreach ($this->listTableNames['TABLE_NAME'] as $key => $table) {
                $tableType = strtoupper($this->listTableNames['TABLE_TYPE'][$key] ?? TableInfo::TB_TYPE_TABLE);
                if ($tableType !== TableInfo::TB_TYPE_TABLE) {
                    continue;
                }
                if ($count >= $maxShortcuts) {
                    break;
                }
                $label  = $this->formatMenuLabel($table);
                $action = TGeneratorHelper::toPascalCase($table).'FormList';
                $lines[] = ESP."<menuitem label='".$label."'>";
                $lines[] = ESP.ESP.'<icon>fas:table fa-fw</icon>';
                $lines[] = ESP.ESP.'<action>'.$action.'</action>';
                $lines[] = ESP.ESP.'<title>'.$label.'</title>';
                $lines[] = ESP.ESP.'<mobile>N</mobile>';
                $lines[] = ESP.'</menuitem>';
                $count++;
            }
        }

        $lines[] = '</menu>';
        $content = implode(EOL, $lines);
        if ($print) {
            echo $content;
        } else {
            return $content;
        }
    }
    //--------------------------------------------------------------------------------------
    /**
     * Gera o conteúdo de menu-public.xml (menu da área pública conforme adianti-menuxml).
     *
     * @param bool $print
     * @return string|void
     */
    public function showMenuPublic($print = false)
    {
        $lines = [
            '<menu>',
            ESP."<menuitem label='_t{Home}'>",
            ESP.ESP.'<icon>fas:home fa-fw</icon>',
            ESP.ESP.'<action>WelcomeView</action>',
            ESP.'</menuitem>',
            ESP."<menuitem label='_t{Login}'>",
            ESP.ESP.'<icon>fas:sign-in-alt fa-fw</icon>',
            ESP.ESP.'<action>LoginForm</action>',
            ESP.'</menuitem>',
            '</menu>',
        ];
        $content = implode(EOL, $lines);
        if ($print) {
            echo $content;
        } else {
            return $content;
        }
    }
    //--------------------------------------------------------------------------------------
    public function saveMenuTop($maxShortcuts = 5)
    {
        $dir = $this->getFilePath();
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return file_put_contents($dir.'menu-top.xml', $this->showMenuTop(false, $maxShortcuts)) !== false;
    }
    //--------------------------------------------------------------------------------------
    public function saveMenuPublic()
    {
        $dir = $this->getFilePath();
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return file_put_contents($dir.'menu-public.xml', $this->showMenuPublic(false)) !== false;
    }
}
