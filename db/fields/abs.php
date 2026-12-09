<?php
/**
 * A COLUMN, as a definition to be written into DDL.
 *
 * STATUS: NO CALLERS YET, AND INCOMPLETE ON PURPOSE. Nothing instantiates the `fields` classes except
 * `mwmod_mw_db_tbldef`, and nothing instantiates that — so this whole folder is a builder waiting for
 * a `CREATE TABLE` path that does not exist. It is kept because it is nearly right and because the
 * alternative is somebody writing a schema by hand again.
 *
 * EVERY DEFECT THAT WOULD HAVE MADE ITS FIRST USE FAIL SILENTLY WAS FIXED ON 2026-12-09: the column
 * name was emitted twice in the definition (`` `code` `code`(255) ``, which MySQL rejects), a single
 * column could not be added at all, an unknown column warned instead of answering false, and the
 * default value went through the deprecated escaper — a value it cannot inline now renders as `?`,
 * the same answer every other text rendering in this framework gives (see get_quoted_val()).
 *
 * WHAT IS STILL MISSING is the last step: a field emits its own definition
 * (`get_col_definition_sql()`), and nothing composes a set of them into `CREATE TABLE`. That is a
 * design decision — what the table needs besides its columns — and not a repair.
 */
abstract class mwmod_mw_db_fields_abs extends mw_apsubbaseobj{
	var $Type;
	var $Length=1;
	var $notNull=true;
	var $DEFAULT;
	var $isPRIMARY=false;
	var $COMMENT;
	private $info;//info from tblman->get_tbl_fields()
	
	//var $AUTO_INCREMENT=
	//UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE.
	/*
	data_type [NOT NULL | NULL] [DEFAULT default_value]
      [AUTO_INCREMENT] [UNIQUE [KEY] | [PRIMARY] KEY]
      [COMMENT 'string']
      [COLUMN_FORMAT {FIXED|DYNAMIC|DEFAULT}]
      [STORAGE {DISK|MEMORY|DEFAULT}]
      [reference_definition]
	*/
	
	private $tbldef;
	private $cod;
	/**
	 * A DEFAULT, as this class can write it into a column definition.
	 *
	 * IT ANSWERS A `?` FOR ANYTHING IT CANNOT INLINE, AND THAT IS THE POINT.
	 *
	 * A prepared statement carries values for ROWS, not for a SCHEMA: there is no placeholder in
	 * `CREATE TABLE … DEFAULT ?`. So this method cannot defer the value the way `mwmod_mw_db_sql_where_*`
	 * defers a criterion — there is nothing downstream to bind it. What it can do is the same thing the
	 * rest of this framework does with a value it will not spell into a statement: say `?`.
	 *
	 * WHY NOT THROW. Throwing here broke the convention that matters more: this rendering is read by a
	 * developer looking at a definition (`get_col_definition_sql()`, a debug screen), and a screen that
	 * dies because a column's default carries an apostrophe tells you nothing about the column. A `?`
	 * in the output says "this one is not inlinable" in one character, and the definition around it
	 * still reads.
	 *
	 * AND WHY NOT ESCAPE. `real_escape_string()` is deprecated, and a hand-written escaper cannot know
	 * the connection's charset. A default here is a constant declared in code (`""`, `"USD"`, `0`),
	 * never something a learner typed, so the honest handling of a value that needs escaping is to
	 * refuse to invent a literal for it — not to guess at one.
	 *
	 * THE CONSEQUENCE, STATED SO NOBODY SHIPS IT: a definition containing `DEFAULT ?` is NOT executable
	 * DDL. It means the declaration itself has to change. Today nothing executes these strings — no
	 * caller composes them into a `CREATE TABLE` (see the class note) — so this is a rendering, which
	 * is what it was always used for.
	 *
	 * @param  mixed $val
	 * @return string a SQL literal when one is safe, `?` when it is not
	 */
	function get_quoted_val($val){
		if(is_null($val)){
			return "NULL";
		}
		if(is_bool($val)){
			return $val ? "1" : "0";
		}
		if(is_int($val) || is_float($val)){
			return (string) $val;
		}
		if($this->is_numeric()){
			return (string) ($val + 0);
		}
		$val=(string) $val;
		if(preg_match('/[\'"\\\\\x00-\x1f]/', $val)){
			return "?";
		}
		return "'".$val."'";
	}
	function is_text(){
		return false;
	}
	
	function is_numeric(){
		return false;	
	}
	//definition
	/**
	 * The column type with its size: `VARCHAR(255)`.
	 *
	 * IT STARTS FROM THE TYPE AND NOT FROM THE NAME. This used to begin with
	 * `get_sql_rel_name()`, so it produced `` `code`(255) `` — and its caller, `get_col_definition_sql_list()`,
	 * already puts the name first. The two together emitted
	 * `` `code` `code`(255) NOT NULL `` , which MySQL rejects: a definition that cannot be executed
	 * and whose shape looks plausible enough to read past.
	 */
	function get_sql_type_with_size(){
		$r=$this->get_sql_type();
		if($v=$this->get_sql_size()){
			$r.=$v;	
		}
		return $r;
	}
	function get_sql_size(){
		return "(".$this->Length.")";	
	}
	function get_sql_type(){
		return $this->Type;	
	}
	function get_sql_rel_name(){
		return "`".$this->get_rel_name()."`";
	}
	function get_rel_name(){
		return $this->cod;	
	}
	function get_col_definition_sql(){
		if(!$list=$this->get_col_definition_sql_list()){
			return false;	
		}
		return implode(" ",$list);
	}
	function get_col_definition_sql_list(){
		$list=array();
		$list[]=$this->get_sql_rel_name();
		if($v=$this->get_sql_type_with_size()){
			$list[]=$v;	
		}
		$this->set_col_definition_sql_list_options($list);
		return $list;
	}
	function set_col_definition_sql_list_options_null_def(&$list){
		if($this->notNull){
			$list[]="NOT NULL";	
		}
		if(isset($this->DEFAULT)){
			if(is_null($this->DEFAULT)){
				$list[]="DEFAULT NULL";		
			}else{
				$list[]="DEFAULT ".$this->get_quoted_val($this->DEFAULT);		
			}
		}
			
	}
	
	function set_col_definition_sql_list_options(&$list){
		$this->set_col_definition_sql_list_options_null_def($list);
	}
	
	function get_create_tbl_sql(){
		return $this->get_col_definition_sql();	
	}
	final function __get_priv_tbldef(){
		return $this->tbldef; 	
	}
	final function __get_priv_cod(){
		return $this->cod; 	
	}
	
	final function set_tbldef($tbl){
		$this->tbldef=$tbl;
	}
	final function init($cod){
		$this->cod=$cod;
		$this->after_init();
	}
	function after_init(){
			
	}
	private $dbman;
	/**
	 * Escape a value for a statement that has no parameters.
	 *
	 * NOBODY CALLS THIS ANY MORE. `get_quoted_val()` was its one reader, and it now decides the DDL
	 * literal itself: numbers bare, text quoted only when it cannot end the quote, anything else
	 * refused. The method stays declared because it is part of the deprecated surface the whole
	 * framework carries, not because a caller wants it.
	 *
	 * THE FALLBACK IS THE DANGEROUS HALF. When there is no dbman it escapes by hand with `strtr()`, and
	 * a hand-rolled escaper cannot know the connection's charset — which is the entire reason MySQL
	 * has a server-side one. The `'NULL'` it answers for a null is quoted, so a caller that inlined
	 * it would write the four-letter word rather than the keyword. Both flaws are recorded here
	 * rather than repaired: repairing them would make this look like a safe routine to call.
	 *
	 * @param  mixed $txt
	 * @return mixed
	 * @deprecated Uses legacy mysql_* behavior. Prefer parameterized statements.
	 */
	function real_escape_string($txt){
		if($man=$this->get_dbman()){
			return $man->real_escape_string($txt);	
		}
		$input=$txt;

		if (is_null($input)) {
			return 'NULL';
		}

		// Convertimos a string y forzamos UTF-8
		$str = (string)$input;
		$str = mb_convert_encoding($str, 'UTF-8', 'UTF-8');

		// Reemplazamos manualmente los caracteres peligrosos
		$search = [
			"\\"  => "\\\\",
			"\x00" => "\\0",
			"\n"  => "\\n",
			"\r"  => "\\r",
			"'"   => "\\'",
			'"'   => '\\"',
			"\x1a" => "\\Z",
		];
		$escaped = strtr($str, $search);
		return $escaped;

		//return mysql_real_escape_string($val);	
		
	}
	function load_dbman(){
		if($this->tbldef){
			if($m=$this->tbldef->dbman){
				return $m;	
			}
		}
		
		return 	$this->mainap->get_submanager("db");	
	}
	function get_dbman(){
		return $this->__get_priv_dbman();	
	}
	final function set_dbman($man){
		$this->dbman=$man;
	}
	final function __get_priv_dbman(){
		if(!isset($this->dbman)){
			$this->dbman=$this->load_dbman();
		}
		return $this->dbman; 	
	}


	
	
	
}
?>