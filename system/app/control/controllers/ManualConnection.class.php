<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 7.1
 */
class ManualConnection
{
    /**
     * Transforma os parametros do Form para o padrão do Adianti 
     * @param array $db
     * @return array
     */
    public static function transFormParam($db)
    {   
        $paramConnect = array();
        $paramConnect['host'] = $db['HOST'] ?? null;
        $paramConnect['port'] = $db['PORT'] ?? null;
        $paramConnect['name'] = $db['DATABASE'] ?? null;
        $paramConnect['user'] = $db['USER'] ?? null;
        $paramConnect['pass'] = $db['PASSWORD'] ?? null;
        $paramConnect['type'] = $db['TYPE'] ?? null;
        $paramConnect['prep'] = $db['PREP'] ?? null;
        $paramConnect['file'] = $db['DATABASE'] ?? null;
        return $paramConnect;
    }
    
    public static function testConnection($db)
    {
        $db = self::transFormParam($db);
        TTransaction::open(NULL, $db); // open transaction
        $conn = TTransaction::get(); // get PDO connection             
        TTransaction::close(); // close transaction
        return $conn;
    }
}