<?php
class  mwmod_mw_db_sqlsrv_tbl extends mwmod_mw_db_tbl{
	function __construct($dbman,$tbl){
		$this->init($dbman,$tbl);	
	}
	function createFieldsManagers(){
		$sql = "SELECT * 
            FROM [INFORMATION_SCHEMA].COLUMNS 
            WHERE TABLE_NAME = '$this->tbl'";

		//$sql="SHOW FULL COLUMNS from ".$this->tbl;
       
		$r=array();
		if($query=$this->dbman->query($sql)){
			while ($data=$this->fetch_assoc($query)){
				
				if($id=$data["COLUMN_NAME"]){
					if($item=$this->createFieldMan($id,$data)){
						$r[$id]=$item;	
					}
				}
			}
		
		}
		return $r;

	}
	function createFieldMan($cod,$data=false){
		$item=new mwmod_mw_db_sqlsrv_tblfield($cod,$data,$this);
		return $item;	
	}
	/**
	 * THE ONE METHOD THIS CLASS WAS MISSING, and it could only ever fail.
	 *
	 * `mwmod_mw_db_tbl::get_current_status()` answers with `SHOW TABLE STATUS LIKE '…'`, which is
	 * MySQL syntax. Every metadata reader in this class was rewritten for this driver; this one was
	 * not, so the class looked complete while one of its methods sent a statement SQL Server rejects
	 * — and because the method answers false on any failure, that rejection was indistinguishable
	 * from "there is no such table".
	 *
	 * IT ANSWERS FALSE RATHER THAN GUESSING. The only caller of this method in the entire codebase
	 * is `get_new_avaible_id()` (`mw/manager/man.php:145`), which asks for `Auto_increment`, and
	 * that caller has no callers of its own. Writing an `INFORMATION_SCHEMA` + `IDENT_CURRENT`
	 * translation for a path nothing runs would be untested SQL against a driver no installation
	 * here uses, and an id read from a query nobody has executed is worse than an honest "unknown":
	 * false is already what this method answers when it fails, and what the caller understands.
	 *
	 * IF THIS DRIVER EVER BECOMES REAL, the replacement is `COLUMNPROPERTY(…,'IsIdentity')` to find
	 * the identity column and `IDENT_CURRENT` for its seed — and it arrives with a test, because the
	 * difference between that seed and the last value handed out is exactly the kind of off-by-one
	 * that corrupts ids slowly.
	 *
	 * @param  string|false $cod
	 * @return false
	 */
	function get_current_status($cod=false){
		return false;
	}

	function load_tbl_fields(){
		$sql = "SELECT * 
            FROM [INFORMATION_SCHEMA].COLUMNS 
            WHERE TABLE_NAME = '$this->tbl'";

		//$sql="SHOW FULL COLUMNS from ".$this->tbl;
       
		$r=array();
		if($query=$this->dbman->query($sql)){
			while ($data=$this->fetch_assoc($query)){
				
				if($id=$data["COLUMN_NAME"]){
					$r[$id]=$data;	
					
				}
			}
		
		}
		return $r;

		
	}

	
}

?>