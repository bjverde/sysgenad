<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateRestServiceTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        $listColumnsProperties = [
            'COLUMN_NAME' => ['id', 'nome', 'email', 'senha', 'api_token'],
            'DATA_TYPE'   => ['int', 'varchar', 'varchar', 'varchar', 'varchar'],
        ];
        $this->create = new TCreateRestService('service', 'tipo_cliente', $listColumnsProperties);
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsPascalCaseServiceClassAndFileName()
    {
        $this->assertSame('TipoClienteRestService', $this->create->getClassName());
        $this->assertSame('TipoClienteRestService.php', $this->create->getFileName());
        $this->assertSame('TipoCliente', $this->create->getModelClassName());
    }

    public function testShowExcludesSensitiveColumnsFromAttributes()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString('class TipoClienteRestService extends AdiantiRecordService', $output);
        $this->assertStringContainsString("const DATABASE      = 'maindatabase';", $output);
        $this->assertStringContainsString("const ACTIVE_RECORD = 'TipoCliente';", $output);
        $this->assertStringContainsString("const ATTRIBUTES    = ['id', 'nome', 'email'];", $output);
        $this->assertStringNotContainsString("'senha'", $output);
        $this->assertStringNotContainsString("'api_token'", $output);
        $this->assertStringContainsString('// const REST_KEY =', $output);
        $this->assertStringNotContainsString('?>', $output);
    }

    public function testHtaccessRoutesFollowAdiantiRestStandard()
    {
        $routes = $this->create->getHtaccessRoutes();
        $this->assertCount(4, $routes);
        $this->assertStringContainsString('RewriteRule ^tipo-cliente/([A-Za-z0-9]*)$ rest.php?class=TipoClienteRestService&method=handle&id=$1&%{QUERY_STRING} [NC]', $routes[1]);

        $block = TCreateRestService::buildHtaccessRestBlock([
            'TABLE_NAME' => ['tipo_cliente', 'produto'],
        ]);
        $this->assertStringContainsString('ApplicationAuthenticationRestService&method=getToken', $block);
        $this->assertStringContainsString('TipoClienteRestService', $block);
        $this->assertStringContainsString('ProdutoRestService', $block);
    }

    public function testBuildRestSecureTemplateSupportsBasicRestKeyAndJwtBearer()
    {
        $template = TCreateRestService::buildRestSecureTemplate();

        $this->assertStringContainsString('class AdiantiRestServer', $template);
        $this->assertStringContainsString('::REST_KEY', $template);
        $this->assertStringContainsString("['general']['rest_key']", $template);
        $this->assertStringContainsString('Basic ', $template);
        $this->assertStringContainsString('Bearer ', $template);
        $this->assertStringContainsString('ApplicationAuthenticationRestService::validateToken($jwt)', $template);
        $this->assertStringContainsString("AdiantiCoreApplication::execute(\$class, \$method, \$request, 'rest')", $template);
        $this->assertStringNotContainsString('?>', $template);
    }
}
