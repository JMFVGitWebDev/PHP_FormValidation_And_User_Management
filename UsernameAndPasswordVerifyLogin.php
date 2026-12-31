<?php
    
//This is a script that verifies that login credentials (username and password) entered into and submitted via a login form on the front end are valid and that access into the
//application is to be granted. This script will check to see if the username entered in by the user and sent into this script exists in the UserLogins database, and this script is a also //complement to the password hash creation done in "RegisterNewUser.php" in that the password_verify function is used here as well in this
//file to determine whether or not there is a match between the hash that was generated and saved to the database in "RegisterNewUser.php" and the password entered in by the user.
    
//Declare this variable whose value will be based on whether or not the username entered by the user matches one found in the table. Initialize it
//to false because it will only be set to true if a username match is encountered.
$UsernameMatchFlag = false;    

//Declare a variable that will be set equal to the password hash of the matching username for password_verify to check the validity of the password input by the user.
$PasswordHashToAssess;

//First, we must declare and initialize the values that are passed into this script that are to be verified: username and password.    
$LoginUsername = $_POST['LoginUsername'];
$LoginPassword = $_POST['LoginPassword'];

//Next, we declare and initialize the DBMS type that was sent in as well so that we know how to properly construct a DSN string and connect to the database properly.
$DBMS = $_POST['DBMS'];

//Database credentials are also essential to pass into this script to access the database properly.
$HostName = $_POST['HostName'];
$DBUsername = $_POST['DBUsername']; 
$DBPassword = $_POST['DBPassword'];
$DBName = $_POST['DBName'];
$Port = $_POST['Port'];
$FilePathToDB = $_POST['FilePathToDB'];

//Manage DSN Strings according to DBMS in question.
if ($DBMS == "MySQL") {
    
    //Follow the MySQL syntax rules for DSN string creation
    $DataSourceNameString = "mysql:host=".$HostName.";port=".$Port.";dbname=".$DBName.";";
   
}

//Many DBMS's other than MySQL take double quotes as encasings for column names instead of backticks, so in the case of any of these other DBMS's being used, adjust the query //accordingly.
if ((in_array($DBMS, ['PostgreSQL', 'Oracle', 'SQLite(File-Based)', 'SQLite(In-Memory)', 'SQLServer'], true))) {
    
    //Follow the syntax rules for each specific type of DBMS for DSN string creation
    
    if ($DBMS == "PostgreSQL") {
        
         $DataSourceNameString = "pgsql:host=".$HostName.";port=".$Port.";dbname=".$DBName.";user=".$DBUsername.";password=".$DBPassword.";";
        
    }
    
    if ($DBMS == "Oracle") {
        
         $DataSourceNameString = "oci:dbname=//".$HostName.":".$Port."/".$DBName; 
         					
        
    } 
    
    if ($DBMS == "SQLite(File-Based)") {
        
           $DataSourceNameString = "sqlite:/".$FilePathToDB.$DBName;
         					
        
    } 
    
    if ($DBMS == "SQLite(In-Memory)") {
        
           $DataSourceNameString = "sqlite::memory:";
         					
        
    } 
    
    if ($DBMS == "SQLServer") {
        
           $DataSourceNameString = "sqlsrv:Server=".$HostName.",".$Port.";Database=".$DBName;
         					
        
    } 
   
    
   
   
}

//Use a try-catch block to account for any errors that may arise when connecting to or interfacing with the database.
try {
    $PHPDataObjectsVerifyLoginConnectionInstance = new PDO($DataSourceNameString, $DBUsername, $DBPassword, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    //The query used here is simple enough to not need a variable as a container or DBMS-specific syntax adjustment.
    $VerifyLoginQueryStatementToExecute = $PHPDataObjectsVerifyLoginConnectionInstance->prepare("Select * FROM  UserLogins;");

    // Execute the query
    $VerifyLoginQueryStatementToExecute->execute([]);

    //In an identically functional way as the comparison between the user-entered username and the field values in the UserLogins table that takes place in "RegisterNewUser.php", 
    //we are looping through each field value in UserLogins here to see if any of them match up with the username entered in by the user. The only difference between this script and
    //"RegisterNewUser.php", of course, is that in this situation a match is a POSITIVE occurrence and satisfies one of the requirements for verification.
    $UserLoginsUsernameArray = $VerifyLoginQueryStatementToExecute->fetchAll(PDO::FETCH_ASSOC);

	
	foreach ($UserLoginsUsernameArray as $UsernameToCompare) {
        
        if ($UsernameToCompare['Username'] == $LoginUsername) {
            
            //Set the success flag to true if we have a match.
            //Because "RegisterNewUser.php" only allows for unique usernames to be entered into the UserLogins table, there should be one match and one match only, if at all.
            $UsernameMatchFlag = true;
            
            //If we have a match, then set the PasswordHashToAssess variable equal to the record's PasswordHash field value.
            $PasswordHashToAssess = $UsernameToCompare['PasswordHash'];
           	
        }
    	
	}
    
    //If, after looping through every single UserLogins field value for Username, there is no match, then the username is not found and the script should be exited here.
    if ($UsernameMatchFlag == false) {
        
        echo "Username not found. Please try again.";
        exit();
        
    }
    
    //If a username match does occur, then proceed to verifying the password entered.
	if ($UsernameMatchFlag == true) {
    
        	if (password_verify($LoginPassword, $PasswordHashToAssess)) {
                //Message of a successful login will be passed back to the front end!
    			echo "Login successful!";
    			
			}
        
        	else {
                echo "Password incorrect. Please try again.";
                
            }
    
    
	}
    
} catch (PDOException $PHPDataObjectsException) {
    echo "Database error: " . $PHPDataObjectsException->getMessage();
}

?>
