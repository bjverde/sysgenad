<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateMigrationTest extends TestCase
{
    public function testShowGeneratesInitialSchemaFormDinMigration()
    {
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue('GEN_SYSTEM_VERSION', '2.0.0');

        $gen = new TCreateMigration();
        $gen->addTableSchema('categoria', [
            'COLUMN_NAME' => ['id', 'nome'],
            'DATA_TYPE'   => ['int', 'varchar'],
            'CHAR_MAX'    => [null, 100],
            'REQUIRED'    => ['true', 'true'],
        ]);
        $gen->addTableSchema('produto', [
            'COLUMN_NAME' => ['id', 'nome', 'preco'],
            'DATA_TYPE'   => ['int', 'varchar', 'decimal'],
            'CHAR_MAX'    => [null, 150, null],
            'REQUIRED'    => ['true', 'true', 'false'],
        ]);

        $this->assertSame('V002CreateInitialSchema', $gen->getClassName());
        $this->assertSame('V002CreateInitialSchema.php', $gen->getFileName());

        $output = $gen->show(false);
        $this->assertStringContainsString('class V002CreateInitialSchema extends FormDinMigration', $output);
        $this->assertStringContainsString("return 'V002';", $output);
        $this->assertStringContainsString("return 'maindatabase';", $output);
        $this->assertStringContainsString("return '2.0.0';", $output);
        $this->assertStringContainsString("if (!\$this->tableExists('categoria'))", $output);
        $this->assertStringContainsString('CREATE TABLE categoria (id INT PRIMARY KEY, nome VARCHAR(100) NOT NULL)', $output);
        $this->assertStringContainsString('CREATE TABLE produto (id INT PRIMARY KEY, nome VARCHAR(150) NOT NULL, preco DECIMAL(15,2) NULL)', $output);

        // Verifica ordem reversa no down() (produto antes de categoria)
        $posDropProd = strpos($output, 'DROP TABLE produto');
        $posDropCat  = strpos($output, 'DROP TABLE categoria');
        $this->assertNotFalse($posDropProd);
        $this->assertNotFalse($posDropCat);
        $this->assertLessThan($posDropCat, $posDropProd);
        $this->assertStringNotContainsString('?>', $output);
    }
}
