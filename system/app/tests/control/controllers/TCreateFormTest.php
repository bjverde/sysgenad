<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 5.6
 */

$path = __DIR__.'/../../';
require_once $path.'mockDatabase.php';

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Error\Warning;

class TCreateFormTest extends TestCase
{	

	private $create;	
	
	/**
	 * Prepares the environment before running a test.
	 */
	protected function setUp(): void {
		parent::setUp ();
		$listColumnsProperties  = array();
		$listColumnsProperties['COLUMN_NAME'][] = 'idTest';
		$listColumnsProperties['COLUMN_NAME'][] = 'nm_test';
		$listColumnsProperties['COLUMN_NAME'][] = 'tip_test';
		$this->create = new TCreateForm('modulos','test',$listColumnsProperties);
	}
	
	/**
	 * Cleans up the environment after running a test.
	 */
	protected function tearDown(): void {
		parent::tearDown ();
		$this->create = null;
	}
	
	public function testConvertDataType2FormDinType_DATETIME(){
	    $expected = TCreateForm::FORMDIN_TYPE_DATE;
	    $result = TCreateForm::convertDataType2FormDinType('DATETIME');
	    $this->assertSame($expected, $result);
	}

	public function testConvertDataType2FormDinType_DATETIME_Mysql(){
	    $expected = TCreateForm::FORMDIN_TYPE_DATETIME;
	    $result = TCreateForm::convertDataType2FormDinType('DATETIME',TFormDinPdoConnection::DBMS_MYSQL);
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_DATETIME2(){
	    $expected = TCreateForm::FORMDIN_TYPE_DATE;
	    $result = TCreateForm::convertDataType2FormDinType('DATETIME2');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_DATE(){
	    $expected = TCreateForm::FORMDIN_TYPE_DATE;
	    $result = TCreateForm::convertDataType2FormDinType('DATE');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_TIMESTAMP(){
	    $expected = TCreateForm::FORMDIN_TYPE_DATE;
	    $result = TCreateForm::convertDataType2FormDinType('TIMESTAMP');
	    $this->assertSame($expected, $result);
	}

	public function testConvertDataType2FormDinType_TIMESTAMP_MySQl(){
	    $expected = TCreateForm::FORMDIN_TYPE_DATETIME;
	    $result = TCreateForm::convertDataType2FormDinType('TIMESTAMP',TFormDinPdoConnection::DBMS_MYSQL);
	    $this->assertSame($expected, $result);
	}	
	
	public function testConvertDataType2FormDinType_BIGINT(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('BIGINT');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_DECIMAL(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('DECIMAL');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_DOUBLE(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('DOUBLE');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_FLOAT(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('FLOAT');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_INT(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('INT');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_INT64(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('INT64');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_INTEGER(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('INTEGER');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_NUMERIC(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('NUMERIC');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_NUMBER(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('NUMBER');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_REAL(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('REAL');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_SMALLINT(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('SMALLINT');
	    $this->assertSame($expected, $result);
	}
	
	public function testConvertDataType2FormDinType_TINYINT(){
	    $expected = TCreateForm::FORMDIN_TYPE_NUMBER;
	    $result = TCreateForm::convertDataType2FormDinType('TINYINT');
	    $this->assertSame($expected, $result);
	}

	/*
	public function testShow_Grid_Paginator(){
	    $expectedQtd = 16;	    
	    $this->create->setGridType(FormDinHelper::GRID_SQL_PAGINATION);
	    $this->create->setTableType(TableInfo::TB_TYPE_TABLE);
	    $this->create->addGrid(null);
	    $result = $this->create->getLinesArray();
	    
	    $size = CountHelper::count($result);
	    $this->assertEquals( $expectedQtd, $size);
	}
	*/

	public function testAddMethod_onSave(){
		TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_TRECORD);
		$qtdTab = null;

		$this->create->addMethod_onSave($qtdTab);
		$output = $this->create->getLinesString();

		$this->assertStringContainsString('public function onSave($param = null)', $output);
		$this->assertStringContainsString('TTransaction::open(self::$database);', $output);
		$this->assertStringContainsString('$object->store();', $output);
		$this->assertStringContainsString('TTransaction::rollback();', $output);
	}

	public function testAddMethod_onClear(){
		$qtdTab = ESP.ESP.ESP;

		$this->create->addMethod_onClear($qtdTab);
		$output = $this->create->getLinesString();

		$this->assertStringContainsString('public function onClear($param = null)', $output);
		$this->assertStringContainsString('$this->form->clear(true);', $output);
	}

	public function testAddButtons_VIEW(){
		$qtdTab = ESP.ESP.ESP;

		$this->create->setTableType(TableInfo::TB_TYPE_VIEW);
		$this->create->addButtons($qtdTab);
		$output = $this->create->getLinesString();

		$this->assertStringNotContainsString("_t('Save')", $output);
		$this->assertStringContainsString("_t('Clear')", $output);
		$this->assertStringContainsString("'TestFormList', 'onReload'", $output);
	}

	public function testAddButtons_TABLE(){
		$qtdTab = ESP.ESP.ESP;

		$this->create->setTableType(TableInfo::TB_TYPE_TABLE);
		$this->create->addButtons($qtdTab);
		$output = $this->create->getLinesString();

		$this->assertStringContainsString("_t('Save')", $output);
		$this->assertStringContainsString("_t('Clear')", $output);
		$this->assertStringContainsString("'TestFormList', 'onReload'", $output);
	}
	
	public function testShow_VIEW(){
		$this->create->setTableType(TableInfo::TB_TYPE_VIEW);
		$output = $this->create->show(false);

		$this->assertStringContainsString('class TestForm extends TPage', $output);
		$this->assertStringContainsString("private static \$formId     = 'form_TestForm';", $output);
		$this->assertStringContainsString('new BootstrapFormBuilder(self::$formId);', $output);
		$this->assertStringNotContainsString('public function onSave(', $output);
		$this->assertStringNotContainsString('?>', $output);
	}

	public function testShow_TABLE(){
		TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_TRECORD);
		$this->create->setTableType(TableInfo::TB_TYPE_TABLE);
		$output = $this->create->show(false);

		$this->assertStringContainsString('class TestForm extends TPage', $output);
		$this->assertStringContainsString("private static \$activeRecord = 'Test';", $output);
		$this->assertStringContainsString('TFormDinLabelField::getObjTLabel(', $output);
		$this->assertStringContainsString('public function onSave($param = null)', $output);
		$this->assertStringContainsString('$object = new Test;', $output);
		$this->assertStringContainsString('public function onEdit($param)', $output);
		$this->assertStringNotContainsString('?>', $output);
	}

	public function testShowModernFieldsOmitAuditAndSupportStyles(){
		TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_TRECORD);
		$listColumnsProperties = [
			'COLUMN_NAME' => ['id', 'tipo_cliente_id', 'nm_cliente', 'vl_limite', 'fl_ativo', 'dt_nasc', 'created_at', 'updated_by', 'system_unit_id'],
			'DATA_TYPE'   => ['int', 'int', 'varchar', 'decimal', 'boolean', 'date', 'datetime', 'int', 'int'],
			'FORMDIN_TYPE' => [
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_TEXT,
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_TEXT,
				TCreateFormGeneric::FORMDIN_TYPE_DATE,
				TCreateFormGeneric::FORMDIN_TYPE_DATETIME,
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
			],
			'CHAR_MAX' => [null, null, 100, null, null, null, null, null, null],
			'REQUIRED' => ['true', 'true', 'true', 'false', 'false', 'false', 'false', 'false', 'false'],
			TableInfo::KEY_TYPE => [TableInfo::KEY_TYPE_PK, TableInfo::KEY_TYPE_FK, null, null, null, null, null, null, null],
			'REFERENCED_TABLE_NAME' => [null, 'tipo_cliente', null, null, null, null, null, null, null],
		];

		$form = new TCreateForm('views', 'cliente', $listColumnsProperties);
		$form->setTableType(TableInfo::TB_TYPE_TABLE);
		$outputFormDin = $form->show(false);

		$this->assertStringContainsString("new TDBUniqueSearch('tipo_cliente_id', 'maindatabase', 'TipoCliente', 'id', 'nome')", $outputFormDin);
		$this->assertStringContainsString("\$tipo_cliente_id->setMinLength(2);", $outputFormDin);
		$this->assertStringContainsString("\$tipo_cliente_id->setMask('{id} - {nome}');", $outputFormDin);
		$this->assertStringContainsString("new TNumeric('vl_limite', 2, ',', '.')", $outputFormDin);
		$this->assertStringContainsString("->setUseSwitch(true);", $outputFormDin);
		$this->assertStringContainsString("new TDate('dt_nasc')", $outputFormDin);
		$this->assertStringContainsString("new TRequiredValidator()", $outputFormDin);
		$this->assertStringContainsString("TFormDinLabelField::getObjTLabel(", $outputFormDin);
		$this->assertStringNotContainsString("'created_at'", $outputFormDin);
		$this->assertStringNotContainsString("'updated_by'", $outputFormDin);
		$this->assertStringNotContainsString("'system_unit_id'", $outputFormDin);

		// Estilo Adianti nativo (sob demanda)
		$form->setFormStyle(TableInfo::TP_FORM_STYLE_ADIANTI);
		$outputAdianti = $form->show(false);
		$this->assertStringContainsString("new TLabel(", $outputAdianti);
		$this->assertStringNotContainsString("TFormDinLabelField::getObjTLabel(", $outputAdianti);
	}

	public function testShowLegacyDaoVoModeAndProcedure(){
		TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_DAO_VO);
		$this->create->setTableType(TableInfo::TB_TYPE_TABLE);
		$outputLegacy = $this->create->show(false);
		$this->assertStringContainsString('$vo = new TestVO();', $outputLegacy);
		$this->assertStringContainsString('$controller = new TestController();', $outputLegacy);

		$this->create->setTableType(TableInfo::TB_TYPE_PROCEDURE);
		$outputProc = $this->create->show(false);
		$this->assertStringContainsString('public function onExecute($param)', $outputProc);
		$this->assertStringContainsString("_t('Execute')", $outputProc);
	}

	public function testFkUsesTDBComboOnlyWhenExplicitlyConfiguredAndDetectsDisplayColumn(){
		$listColumnsProperties = [
			'COLUMN_NAME' => ['id', 'uf_id', 'empresa_id', 'setor_id'],
			'DATA_TYPE'   => ['int', 'int', 'int', 'int'],
			'FORMDIN_TYPE' => [
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
			],
			'CHAR_MAX' => [null, null, null, null],
			'REQUIRED' => ['true', 'true', 'true', 'false'],
			TableInfo::KEY_TYPE => [TableInfo::KEY_TYPE_PK, TableInfo::KEY_TYPE_FK, TableInfo::KEY_TYPE_FK, TableInfo::KEY_TYPE_FK],
			'REFERENCED_TABLE_NAME'  => [null, 'uf', 'empresa', 'setor'],
			'REFERENCED_COLUMN_NAME' => [null, 'id_uf', 'id', 'id'],
			TableInfo::FK_TYPE_SCREEN_REFERENCED => [null, TCreateFormGeneric::FORM_FKTYPE_SELECT, null, null],
		];

		TSysgenSession::setValue('FieldsTableSelected', [
			[
				'TABLE_NAME'  => ['uf', 'uf'],
				'COLUMN_NAME' => ['id_uf', 'sigla'],
				'DATA_TYPE'   => ['int', 'char(2)'],
			],
			[
				'TABLE_NAME'  => ['empresa', 'empresa'],
				'COLUMN_NAME' => ['id', 'razao_social'],
				'DATA_TYPE'   => ['int', 'varchar(120)'],
			],
			[
				'TABLE_NAME'  => ['setor', 'setor'],
				'COLUMN_NAME' => ['id', 'codigo_setor'],
				'DATA_TYPE'   => ['int', 'varchar(40)'],
			],
		]);

		try {
			$form = new TCreateForm('views', 'colaborador', $listColumnsProperties);
			$form->setTableType(TableInfo::TB_TYPE_TABLE);
			$output = $form->show(false);

			$this->assertStringContainsString("new TDBCombo('uf_id', 'maindatabase', 'Uf', 'id_uf', 'sigla')", $output);
			$this->assertStringContainsString("new TDBUniqueSearch('empresa_id', 'maindatabase', 'Empresa', 'id', 'razao_social')", $output);
			$this->assertStringContainsString("\$empresa_id->setMask('{id} - {razao_social}');", $output);
			$this->assertStringContainsString("new TDBUniqueSearch('setor_id', 'maindatabase', 'Setor', 'id', 'codigo_setor')", $output);

			$fkLabels = TGeneratorHelper::getListFKTypeScreenReferenced();
			$this->assertSame('TDBUniqueSearch (Padrão)', $fkLabels[TCreateForm::FORM_FKTYPE_AUTOCOMPLETE]);
			$this->assertSame('TDBCombo (Lista Pequena)', $fkLabels[TCreateForm::FORM_FKTYPE_SELECT]);
		} finally {
			TSysgenSession::setValue('FieldsTableSelected', null);
		}
	}

	public function testUploadColumnsGenerateTFileTMultiFileAndAdiantiFileSaveTrait(){
		TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_TRECORD);
		$cols = [
			'COLUMN_NAME' => ['id', 'foto_perfil', 'path_contrato', 'anexos', 'nm_titulo'],
			'DATA_TYPE'   => ['int', 'varchar', 'varchar', 'text', 'varchar'],
			'FORMDIN_TYPE' => [
				TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
				TCreateFormGeneric::FORMDIN_TYPE_TEXT,
				TCreateFormGeneric::FORMDIN_TYPE_TEXT,
				TCreateFormGeneric::FORMDIN_TYPE_TEXT,
				TCreateFormGeneric::FORMDIN_TYPE_TEXT,
			],
			'CHAR_MAX' => [null, 255, 255, null, 100],
			'REQUIRED' => ['true', 'false', 'false', 'false', 'true'],
			TableInfo::KEY_TYPE => [TableInfo::KEY_TYPE_PK, null, null, null, null],
		];

		$this->assertTrue(TCreateFormGeneric::isImageColumn('foto_perfil'));
		$this->assertTrue(TCreateFormGeneric::isFileColumn('path_contrato'));
		$this->assertTrue(TCreateFormGeneric::isMultiFileColumn('anexos'));
		$this->assertFalse(TCreateFormGeneric::isFileColumn('nm_titulo'));

		$form = new TCreateForm('views', 'documento', $cols);
		$form->setTableType(TableInfo::TB_TYPE_TABLE);
		$output = $form->show(false);

		$this->assertStringContainsString('use Adianti\Base\AdiantiFileSaveTrait;', $output);
		$this->assertStringContainsString("new TFile('foto_perfil')", $output);
		$this->assertStringContainsString("->enableImageGallery('160', 120);", $output);
		$this->assertStringContainsString("new TFile('path_contrato')", $output);
		$this->assertStringContainsString("new TMultiFile('anexos')", $output);
		$this->assertStringContainsString("->enableFileHandling();", $output);
		$this->assertStringContainsString("\$this->saveFile(\$object, \$data, 'foto_perfil', 'app/output/uploads/documento');", $output);
		$this->assertStringContainsString("\$this->saveFile(\$object, \$data, 'path_contrato', 'app/output/uploads/documento');", $output);
		$this->assertStringContainsString("\$this->saveFilesByComma(\$object, \$data, 'anexos', 'app/output/uploads/documento');", $output);
	}
}