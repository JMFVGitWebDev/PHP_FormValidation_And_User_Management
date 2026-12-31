<?php
    
//This is a script that receives form data input by a user in the form of a JSON string (mainly of JSON's standard and safe nature when it comes to containing many values as a singular entity with well-defined key/value associations that correspond to the fields of the database) and inserts it into the user database. This script is designed for MySQL databases specifically, as this is the DBMS with which we became most accustomed to using.    
$JSONData = $_POST['UserData'];

//Convert the raw JSON string sent in from the front end into a PHP Associative Array
$AssociativeArrayFromRawJSON = json_decode($JSONData, true);

//Database credentials are also essential to pass into this script to access the database properly for the sake of querying.
$HostName = $_POST['HostName'];
$Username = $_POST['Username']; 
$Password = $_POST['Password'];
$DBName = $_POST['DBName'];
    
//Because each table in the user database that corresponds to a certain screen or webpage of the web application is different in terms of schema, the name of the table
//must be passed in from the front end AJAX call into this PHP script so that the lookup and eventual insertion queries further down in this script's code can be executed properly.
$TableName = $_POST['TableName'];

//Given this table name, we can query against the DBMS to grab the names of each column that makes up the primary key and make sure that we do not have a null or empty value for any of those columns.

$DescribeSQLQueryConnection = mysqli_connect("$HostName","$Username","$Password","$DBName");
$SQLDescribeQuery = "DESCRIBE $TableName;";
$SQLData = mysqli_query($DescribeSQLQueryConnection, $SQLDescribeQuery) or die('Error retrieving data!');

//Declare the array that will contain the data types of every single field, which will be needed when building the SQL insertion query further down in the process
$ColumnDataTypeArray = array();

while($Row = mysqli_fetch_array($SQLData)) {
    
    //Give the array the table's field names as keys for more precise matching with elements of the associative array that was created above when building the SQL insertion query below
    $ColumnDataTypeArray[$Row['Field']] = $Row['Type'];
    
    //Check to see if those fields who are known to the database as primary key components are not missing in the input data sent from the user
    if ($Row['Key'] == 'PRI') {
    	if (empty($AssociativeArrayFromRawJSON[$Row['Field']])) {
        
        	//Place the "$Row" entry into a variable simply for easier processing when it comes to the string of the echo statement immediately afterwards
        	$ColumnName = $Row['Field'];
        
        	echo "ERROR: $ColumnName is required.";
            //Terminate the script if this occurs, as insertion is not possible if any primary key field value(s) are left blank or null.
            exit();
   
    	}
    } 

}



//Assuming that no primary key columns have been left null or blank, we can now go ahead and insert the input data into the appropriate table in the user database.

//First, we must build the SQL insert query by looping through the associative array created earlier to get the column names and values for insertion

//Declare the string that will ultimately contain the first part of the insertion query, and initialize it to the first part of the query that is already known: the 'INSERT INTO' //command, the table name to insert the record into, and the beginning parentheses which will include the list of columns to apply the insertion to.
$SQLInsertionQueryStringFirstPart = "INSERT INTO $TableName (";

//Then, declare the string that will ultimately contain the second part of the insertion query, and initialize it to the second part of the query that is already known: the 'VALUES'
//keyword as well as the beginning parentheses which will include the list of values to be inserted into the table.
$SQLInsertionQueryStringSecondPart = "VALUES (";

$FinalKey = array_key_last($AssociativeArrayFromRawJSON);

foreach ($AssociativeArrayFromRawJSON as $Key => $Value) {
    
    if ($Key != $FinalKey) {
    	
        //MySQL requires a back-tick to encase field names with a space, so account for this with the below if/else block
        if (str_contains($Key, " ")) {
    		$SQLInsertionQueryStringFirstPart = $SQLInsertionQueryStringFirstPart."`".$Key."`, ";
        }    
        
        else {
            
            $SQLInsertionQueryStringFirstPart = $SQLInsertionQueryStringFirstPart.$Key.", ";
            
        }
        //Use the data type array created previously to test the data type of the table column, because if a given table column is expecting a text value then the value from the
        //user input will need to be formatted as such
        if ($ColumnDataTypeArray[$Key] == 'text') {
          
            $SQLInsertionQueryStringSecondPart = $SQLInsertionQueryStringSecondPart.'"'.$Value.'"'.", ";
        }
        
        //Mainly, the data we deal with is of type string (or text in the case of the database tables), integer, decimal, or Boolean, and so any type other than string/text need not
        //be encased in quotation marks.
        else {
            
            $SQLInsertionQueryStringSecondPart = $SQLInsertionQueryStringSecondPart.$Value.", ";
            
        }
        
    }
    
    else {
        
        //MySQL requires a back-tick to encase field names with a space, so account for this with the below if/else block
        if (str_contains($Key, " ")) {
    		$SQLInsertionQueryStringFirstPart = $SQLInsertionQueryStringFirstPart."`".$Key."`) ";
        }    
        
        else {
            
            $SQLInsertionQueryStringFirstPart = $SQLInsertionQueryStringFirstPart.$Key.") ";
            
        }
        
        
        //Use the data type array created previously to test the data type of the table column, because if a given table column is expecting a text value then the value from the
        //user input will need to be formatted as such
        if ($ColumnDataTypeArray[$Key] == 'text') {
          
            $SQLInsertionQueryStringSecondPart = $SQLInsertionQueryStringSecondPart.'"'.$Value.'"'.");";
        }
        
        //Mainly, the data we deal with is of type string (or text in the case of the database tables), integer, decimal, or Boolean, and so any type other than string/text need not
        //be encased in quotation marks.
        else {
            
            $SQLInsertionQueryStringSecondPart = $SQLInsertionQueryStringSecondPart.$Value.");";
            
        }
    }
    
}   

//Concatenate the two parts of the query string together to create the fully formed query
$SQLInsertionQueryString = $SQLInsertionQueryStringFirstPart.$SQLInsertionQueryStringSecondPart;

//Finally, execute the insertion query
$InsertionQueryConnection = new mysqli("$HostName","$Username","$Password","$DBName");
// Check connection
if ($InsertionQueryConnection->connect_error) {
  die("Connection failed: " . $InsertionQueryConnection->connect_error);
}

if ($InsertionQueryConnection->query($SQLInsertionQueryString) === TRUE) {
  echo "New record created successfully!";
} else {
  echo "Error: " . $SQLInsertionQueryString . "<br>" . $InsertionQueryConnection->error;
}

$InsertionQueryConnection->close();

?>
