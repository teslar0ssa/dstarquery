<?php

echo "<html>";
echo "<style type='text/css'>";
echo "BODY { scrollbar-base-color: #99CCFF ; scrollbar-arrow-color: white;scrollbar-DarkShadow-Color: blue; font-family: Verdana, Tahoma; font-size: 20px; }";
echo "table { font-family: Verdana, Tahoma; font-size: 15px; margin-top: 0px; margin-right: 0px; margin-bottom: 0px; margin-left: 0px;padding-top: 0px;padding-right: 0px;padding-bottom: 0px;padding-left: 0px;}";
echo "</STYLE>";


echo "<title>D-Star Information Query Results Beta Version</title><body>";
echo "This system accesses a hourly replicated dstar gateway database.";
echo "<hr>";



$pcname = trim($_POST["pcname"]);
$referer = $_SERVER["HTTP_REFERER"];

if ($pcname == "") {

$pcname = trim($_GET["pcname"]);

}


if ($pcname != "") {

if (preg_match("/^([A-Za-z0-9])*$/", $pcname))
{

	$pcname = strtoupper($pcname);

	echo "Here is the top 10 records starting with: <font color=#0000ff>" . $pcname . "</font><br>";
	
	$dbh = pg_connect("host=localhost dbname=dstar_global user=postgres");

	if (!$dbh) {
     		echo "Error in connection: " . pg_last_error() ."<br>";
 	}
	else
	{
	
		$sql = "select user_cs, pc_hostname from sync_mng where del_flg = 'f' and UPPER(pc_hostname) like '" . $pcname . "%' order by pc_hostname limit 10;";

 		$result = pg_query($dbh, $sql);
 		
		if (!$result) {
     			echo "Error in SQL query: " . pg_last_error() . "<br>";
		 }       
		else
		{

                        echo "<table cellspacing=0 cellpadding=0 border=1>";

                        echo "<tr bgcolor=##4C7D7E>";
                        echo "<td><font color=#ffffff><center>Registerd Users</center></font></td>"; 
                        echo "</tr>";
                        echo "<tr>";
                        echo "<td>";

			echo "<table width='100%' cellspacing=0 cellpadding=0 border=1>";
			echo "<tr bgcolor=#000000>";
			echo "<td><font color=#ffffff><center>User Callsign</center></font></td>";
			echo "<td><font color=#ffffff><center>PC Name</center></font></td>";
			echo "</tr>";

			while ($row = pg_fetch_array($result)) {

				echo "<tr bgcolor=#ffffff>";
					
				echo "<td valign='middle'><center><a href='index.php?callsign=" . $row[0] . "'>" . $row[0] . "</a></center></td>";                                           
                                echo "<td valign='middle'><center>" . $row[1] . "</center></td>";
				
				echo "</tr>";
 			}

			echo "</table>";
				 
			echo "</td>";
			echo "</tr>";

			echo "</table>";

		}

		pg_free_result($result);       


	}       

	pg_close($dbh);
	

	
} 
else 
{
    echo "The name entered doesn't appear valid, only A-Z and 0-9 is allowed as valid input.";

}

echo "<hr>";
}


echo "Enter the pcname you want to search for.";
echo "<form name='input' action='findCSfromName.php' method='post'>";
echo "PC Name: <input type='text' name='pcname' />";
echo "<input type='submit' value='Lookup' />";
echo "</form>";
echo "<BR><BR><BR>";
echo "<font size=2 >";
echo "Links of Interest:<br>";
echo "<a href='http://www.dstarusers.org'>DstarUsers.org</a>";
echo "<br>";
echo "<a href='http://www.dstarinfo.com'>DstarInfo.com</a>";
echo "<br>";
echo "<a href='http://www.florida-dstar.info'>FloridaDstar.info</a>";
echo "</font>";
echo "<HR><font size=1 ><strong>Copyright 2010 - William Stillwell - KI4SWY</strong></font>";
echo "<hr>";
echo "<font size=1 >";
echo "Revision History<br>";
echo "09/26/2010 - Initial Release <br>";
echo "</font>";
echo "</body></html>";


?>


