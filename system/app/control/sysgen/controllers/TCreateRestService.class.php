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
 * Gera classes de serviço REST nativas do Adianti Framework 8 (AdiantiRecordService)
 * e rotas RESTful (.htaccess) seguindo a skill adianti-rest.
 */
class TCreateRestService extends TCreateFileContent
{
    private $tableName;
    private $listColumnsProperties;
    private $databaseName = 'maindatabase';

    private static $sensitiveColumns = [
        'password', 'senha', 'pass', 'token', 'secret', 'api_key', 'hash', 'salt',
    ];

    public function __construct($pathFolder, $tableName, $listColumnsProperties)
    {
        parent::__construct();
        $this->tableName = strtolower((string) $tableName);
        $this->setFileName($this->getClassName().'.php');
        $this->setFilePath($pathFolder);
        TGeneratorHelper::validateListColumnsProperties($listColumnsProperties);
        $this->listColumnsProperties = $listColumnsProperties;
    }
    //--------------------------------------------------------------------------------------
    public function getTableName()
    {
        return $this->tableName;
    }
    public function getModelClassName()
    {
        return TGeneratorHelper::toPascalCase($this->tableName);
    }
    public function getClassName()
    {
        return $this->getModelClassName().'RestService';
    }
    public function setDatabaseName($databaseName)
    {
        $this->databaseName = (string) $databaseName;
    }
    public function getDatabaseName()
    {
        return $this->databaseName;
    }
    //--------------------------------------------------------------------------------------
    public static function isSensitiveColumn($columnName)
    {
        $lower = strtolower((string) $columnName);
        foreach (self::$sensitiveColumns as $term) {
            if ($lower === $term || strpos($lower, $term) !== false) {
                return true;
            }
        }
        return false;
    }
    //--------------------------------------------------------------------------------------
    public function getExposedAttributes()
    {
        $attributes = [];
        $columns = $this->listColumnsProperties['COLUMN_NAME'] ?? [];
        foreach ($columns as $col) {
            if (!self::isSensitiveColumn($col)) {
                $attributes[] = $col;
            }
        }
        return $attributes;
    }
    //--------------------------------------------------------------------------------------
    /**
     * Retorna as 3 regras RESTful de .htaccess para este recurso conforme adianti-rest.
     *
     * @return array<int, string>
     */
    public function getHtaccessRoutes()
    {
        $resource = str_replace('_', '-', $this->tableName);
        $serviceClass = $this->getClassName();

        return [
            '# RESTful routes - '.$serviceClass,
            'RewriteRule ^'.$resource.'/([A-Za-z0-9]*)$ rest.php?class='.$serviceClass.'&method=handle&id=$1&%{QUERY_STRING} [NC]',
            'RewriteRule ^'.$resource.'/([A-Za-z-_0-9]*)/([A-Za-z-_0-9]*)$ rest.php?class='.$serviceClass.'&method=$2&id=$1&%{QUERY_STRING} [NC]',
            'RewriteRule ^'.$resource.'$ rest.php?class='.$serviceClass.'&method=handle&%{QUERY_STRING} [NC]',
        ];
    }
    //--------------------------------------------------------------------------------------
    public static function buildHtaccessRestBlock($listTableNames)
    {
        $lines = [
            '# ============================================================================',
            '# Rotas RESTful geradas pelo SysGenAd (padrão adianti-rest)',
            '# Copie estas regras para o arquivo .htaccess na raiz do sistema Adianti.',
            '# Para segurança com JWT/Basic, renomeie rest-secure.php.dist para rest.php.',
            '# ============================================================================',
            'RewriteEngine On',
            '',
            '# Rota de geração de Token JWT',
            'RewriteRule ^auth/([A-Za-z0-9]*)/([A-Za-z0-9]*)$ rest.php?class=ApplicationAuthenticationRestService&method=getToken&login=$1&password=$2&%{QUERY_STRING} [NC]',
            '',
        ];

        if (!empty($listTableNames['TABLE_NAME']) && is_array($listTableNames['TABLE_NAME'])) {
            foreach ($listTableNames['TABLE_NAME'] as $table) {
                $resource = str_replace('_', '-', strtolower((string) $table));
                $serviceClass = TGeneratorHelper::toPascalCase($table).'RestService';
                $lines[] = '# RESTful routes - '.$serviceClass;
                $lines[] = 'RewriteRule ^'.$resource.'/([A-Za-z0-9]*)$ rest.php?class='.$serviceClass.'&method=handle&id=$1&%{QUERY_STRING} [NC]';
                $lines[] = 'RewriteRule ^'.$resource.'/([A-Za-z-_0-9]*)/([A-Za-z-_0-9]*)$ rest.php?class='.$serviceClass.'&method=$2&id=$1&%{QUERY_STRING} [NC]';
                $lines[] = 'RewriteRule ^'.$resource.'$ rest.php?class='.$serviceClass.'&method=handle&%{QUERY_STRING} [NC]';
                $lines[] = '';
            }
        }

        return implode(EOL, $lines);
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $attrs = $this->getExposedAttributes();
        $attrsFormatted = array_map(function ($col) {
            return "'".$col."'";
        }, $attrs);

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addBlankLine();
        $this->addLine('class '.$this->getClassName().' extends AdiantiRecordService');
        $this->addLine('{');
        $this->addLine(ESP."const DATABASE      = '".$this->getDatabaseName()."';");
        $this->addLine(ESP."const ACTIVE_RECORD = '".$this->getModelClassName()."';");
        $this->addLine(ESP.'const ATTRIBUTES    = ['.implode(', ', $attrsFormatted).'];');
        $this->addBlankLine();
        $this->addLine(ESP.'// Opcional (Adianti 8+): chave Basic exclusiva para este Service');
        $this->addLine(ESP."// const REST_KEY = 'chave_secreta_forte_desta_classe';");
        $this->addLine('}');

        return $this->showContent($print);
    }
}
