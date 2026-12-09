<?php
/**
 * A VIEW on SQL Server.
 *
 * IT DERIVES FROM THE SQLSERVER TABLE MANAGER RATHER THAN FROM mwmod_mw_db_tbl, and that is the
 * whole of this class. A view and a table read their columns from the same place on this driver —
 * `INFORMATION_SCHEMA.COLUMNS` — so `createFieldsManagers()`, `createFieldMan()` and
 * `load_tbl_fields()` are IDENTICAL to the table's, and they already reach the connection through
 * `fetch_assoc()`, which `mwmod_mw_db_tbl` delegates to the dbman. Copying them here, as this file
 * used to, meant two spellings of one query: a fix to the column load would have had to be made
 * twice and would have been made once.
 *
 * WHAT IS ACTUALLY DIFFERENT ABOUT A VIEW IS TWO ANSWERS, and they are the same two the MySQL
 * sibling gives: a view has no storage status (`get_current_status()`), and something has to be able
 * to say that this manager is not a table (`is_view()`).
 *
 * @see mwmod_mw_db_mysqli_view   the same two decisions on the other driver
 */
class  mwmod_mw_db_sqlsrv_view extends mwmod_mw_db_sqlsrv_tbl{

	/**
	 * There is no `SHOW TABLE STATUS` for a view, and SQL Server has no equivalent row.
	 *
	 * The base answers with `SHOW TABLE STATUS LIKE …`, which this driver would reject outright; and
	 * the only caller of that answer is `get_new_avaible_id()`, which asks for an AUTO_INCREMENT. A
	 * view has none, so the honest answer is false and every caller already treats it as "unknown".
	 *
	 * @param  string|false $cod
	 * @return false
	 */
	function get_current_status($cod=false){
		return false;
	}

	/** Useful for debugging, and for anything that must not write to what it is looking at. */
	function is_view(){
		return true;
	}

}


?>