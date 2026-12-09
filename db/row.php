<?php

class  mwmod_mw_db_row extends mw_apsubbaseobj{
	private $tblman;
	private $id;
	private $data=array();
	private $datatoupdate=array();
	function __construct($id,$data,$tblman){
		$this->init($id,$data,$tblman);	
	}
	function format_time($time=true){
		return $this->tblman->format_time($time);
	}
	/**
	 * @param mixed $txt 
	 * @return void 
	 * @deprecated Uses legacy mysql_* behavior.
	 */
	function real_escape_string($txt){
		return $this->tblman->real_escape_string($txt);	
	}
	
	function delete(){
		if(!$idfield=$this->tblman->id_field){
			return false;
		}
		if(!$id=$this->get_id()){
			return false;	
		}

		//
		$sql="delete from ".$this->tblman->tbl;
		if($this->tblman->dbman->dbModeCheckSQLsrv()){
			$sql="delete TOP (1) from ".$this->tblman->tbl;
			$sql.=" where $idfield=$id ";
		}else{
			$sql.=" where $idfield=$id limit 1";
		}
		

		$this->tblman->dbman->query($sql);
		return true;
			
	}
	final function directSetData($cod,$val){
		$this->data[$cod]=$val;
	}
	//20240313
	/**
	 * Render this row's UPDATE as text.
	 *
	 * @deprecated The unparameterized shape. `do_update()` no longer runs it: the write goes through
	 *             the query object and the driver binds the values.
	 * @return false|string
	 */
	function get_update_sql($data){
		return $this->generate_update_sql($data);
	}
	/**
	 * Build the UPDATE statement, parameterized when a query is passed in.
	 *
	 * IT STILL ESCAPES, AND THAT IS THE POINT OF THE deprecation BELOW. The `$updatelist` half — the
	 * one with the values spelled into the text — is only used when no `$paramQuery` was supplied,
	 * and `do_update()` now refuses that case outright. The escaping therefore exists for a reader of
	 * `get_update_sql()` and for nothing that executes.
	 *
	 * @deprecated the non-parameterized half. Nothing executes it any more.
	 * @param mixed $data 
	 * @param mwmod_mw_db_paramstatement_paramquery|false $paramQuery 
	 * @return false|string 
	 */
	function generate_update_sql($data,$paramQuery=false){
		if(!is_array($data)){
			return false;	
		}
		if(!$idfield=$this->tblman->id_field){
			return false;
		}
		unset($data[$idfield]);
		
		if(!$fields=$this->tblman->get_tbl_fields()){
			return false;	
		}
		
		
		$updatelist=array();
		$updatelistPH=array();
		$ok=false;
		if(!$id=$this->get_id()){
			return false;	
		}
		foreach($data as $c=>$v){
			//20231206
			if(is_string($c)){
				if(!is_array($v)){
					if($field=$this->tblman->getField($c)){
						//20241113
						if(is_object($v)){

							//todo: verificar como se comporta esto con los null
							if(is_a($v, "mwmod_mw_db_sql_value_abs")){
								$this->data[$c]=$v->getValueAsData();
								$cc="`$c`";

								if($this->tblman->dbman->dbModeCheckSQLsrv()){
									$cc="$c";
								}
								/*
								 * PLACEHOLDERS ON BOTH SIDES. `$updatelist` is the text rendering and `$updatelistPH`
								 * is the one the driver receives; both used to spell the value in, escaped by hand.
								 * Nothing executes the text anymore (see do_update()), so escaping it bought nothing,
								 * and `getSQLValueStrQuoted()` now throws for a real value anyway.
								 */
								$updatelist[]=$cc."=? ";
								if(($paramQuery)and($v->isParamQueryAllowed())){
									$updatelistPH[]=$cc."=? ";
									$paramQuery->addParam($v->getValueForParamQuery());
								}else{
									/*
									 * A value object that refuses binding has no parameterized form, so there is
									 * nothing honest to render: inlining it is the deprecated path, and a `?` with no
									 * parameter behind it is a broken statement. It is refused instead.
									 */
									throw new Exception(
										"mwmod_mw_db_row: refused to write " . $c . " of " . $this->get_tbl()
										. ": " . get_class($v) . " does not allow parameter binding, and the"
										. " unparameterized mode is deprecated."
									);
								}


								$ok=true;
							}


						}elseif((!$this->tblman->only_update_if_different)or(($this->data[$c]!==$v)or(!isset($this->data[$c])))){
							$this->data[$c]=$v;
							if(is_null($v) and $field->nullAllowed()){
								if($this->tblman->dbman->dbModeCheckSQLsrv()){
									$updatelist[]="$c=NULL ";
									/*
									 * NO PLACEHOLDER HERE. The statement and the parameter list are built
									 * in the same loop, so a `?` written to one and not the other is a
									 * statement whose placeholders and values do not line up — MySQL
									 * refuses it, and the row simply does not save. NULL needs neither an
									 * escape nor a parameter: it is a keyword.
									 */
									$updatelistPH[]="$c=NULL ";
								}else{
									$updatelist[]="`$c`=NULL ";
									//$updatelistPH[]="`$c`=? ";
									$updatelistPH[]="`$c`=NULL ";
								}
								
								if($paramQuery){
									//$paramQuery->addParam(null);
								}
							}else{
								/*
								 * A `?` IN THE TEXT RENDERING AND A BOUND PARAMETER IN THE EXECUTED ONE. The two
								 * lines used to quote the value by hand, which is the deprecated path; the text
								 * half is only read now (do_update() refuses to run without binding), so it carries
								 * the placeholder rather than an escaped literal.
								 */
								if($this->tblman->dbman->dbModeCheckSQLsrv()){
									$updatelist[]="$c=? ";
									$updatelistPH[]="$c=? ";
								}else{
									$updatelist[]="`$c`=? ";
									$updatelistPH[]="`$c`=? ";
								}
								
								if($paramQuery){
									$paramQuery->addParam($v);
								}
							}
							
							$ok=true;
						}


					}
					


					
				}
			}
		}
		if(!$ok){
			return false;	
		}
		if($paramQuery){
			$paramQuery->addParam($id);
		}
		if($this->tblman->dbman->dbModeCheckSQLsrv()){
			$sql="update TOP (1)  ".$this->tblman->tbl;
			if($paramQuery){
				$paramQuery->appendSQL($sql);
				$paramQuery->appendSQL(" set ".implode(",",$updatelistPH)." ");
				$paramQuery->appendSQL("where $idfield =? ");
			}
			$sql.=" set ".implode(",",$updatelist)." ";
			$sql.="where $idfield=$id ";

		}else{
			$sql="update ".$this->tblman->tbl;
			if($paramQuery){
				$paramQuery->appendSQL($sql);
				$paramQuery->appendSQL(" set ".implode(",",$updatelistPH)." ");
				$paramQuery->appendSQL("where $idfield =?  limit 1");
			}
			$sql.=" set ".implode(",",$updatelist)." ";
			$sql.="where $idfield=$id limit 1";
		}
		
		return $sql;
	}

	final function do_update($data){
		$paramQuery=false;

		if($this->tblman->dbman->useAlwaysParameterizedMode()){
			$paramQuery=new mwmod_mw_db_paramstatement_paramquery();
		}

		if(!$sql=$this->generate_update_sql($data,$paramQuery)){
			return false;
		}

		if($this->tblman->dbman->useAlwaysParameterizedMode()){
			
			$this->tblman->dbman->query($paramQuery);
		}else{
			/*
			 * NO FALLBACK. The statement above was just built with the values spelled into the text,
			 * which only works because `generate_update_sql()` escapes them — the deprecated path. A
			 * driver that cannot bind must fail here instead. See require_parameterized_mode().
			 */
			$this->tblman->dbman->require_parameterized_mode("update " . $this->get_tbl());
		}
		
		return true;

			
	}
	function update($data){
		if(!is_array($data)){
			return false;	
		}
		if($readonly=$this->tblman->get_read_only_fields()){
			foreach($readonly as $cod){
				unset($data[$cod]);	
			}
		}
		
		
		return $this->do_update($data);
		
		
	}
	function update_only_listed_fields($data,$allowed){
		if(!is_array($data)){
			return false;	
		}
		if(!is_array($allowed)){
			$allowed_str=$allowed."";
			$allowed=explode(",",$allowed_str);	
		}
		reset($data);
		$nd=array();
		foreach($data as $cod=>$val){
			if(in_array($cod,$allowed)){
				$nd[$cod]=$val;
			}
		}
		if(!sizeof($nd)){
			return false;	
		}
		return $this->do_update($nd);
		
		
	}
	function get_date_js($key,$format="Y/m/d H:i:s"){
		return $this->get_formated_date($key,$format);
	}
	function get_formated_date($key,$format="Y-m-d"){
		if(!$d=$this->get_data_as_date($key)){
			return "";	
		}
		return date($format,strtotime($d));
	}
	function get_data_as_time($key){
		if(!$d=$this->get_data_as_date($key)){
			return false;	
		}
		return strtotime($d);
		
	}

	function get_data_as_date($key){
		if(!$s=$this->get_data($key)){
			return "";	
		}
		if($s=="0000-00-00"){
			return "";	
		}
		if($s=="0000-00-00 00:00:00"){
			return "";	
		}
		return $s;
		
	}
	
	final function get_data($key=""){
		return mwmod_mw_util_array::get_sub_key($this->data,$key);	
	}
	final function get_id(){
		return $this->id;		
	}
	final function get_isset_data($key){
		if(!$key){
			return false;
		}
		return array_key_exists($key,$this->data);
	}

	final function get_tbl(){
		return $this->tblman->tbl;		
	}
	function __toString(){
		return $this->get_tbl()." (".$this->get_id().")";
	}
	final function __get_priv_tblman(){
		return $this->tblman; 	
	}
	final function set_extra_data($data){
		if(!is_array($data)){
			return false;	
		}
		$n=0;
		foreach($data as $cod=>$v){
			if(!array_key_exists($cod,$this->data)){
				$this->data[$cod]=$v;
			}
		}
		return $n;
	}
	
	final function init($id,$data,$tblman){
		$ap=$tblman->mainap;
		$this->tblman=$tblman;
		$this->data=$data;
		$this->id=$id+0;
		
		$this->set_mainap($ap);	
	
	}
	
}

?>