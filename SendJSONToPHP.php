<!DOCTYPE html>
<html>

<script src='https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js'></script>
<link rel='stylesheet' type='text/css' href='https://cdn.datatables.net/2.3.6/css/dataTables.dataTables.min.css'/>
<script type="text/javascript" src="https://cdn.datatables.net/2.3.6/js/dataTables.min.js"></script>

<!--<script src="https://cdn.jsdelivr.net/npm/dt-colresize@2.6.0/js/dataTables.colResize.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/dt-colresize@2.6.0/css/dataTables.colResize.min.css" rel="stylesheet">-->

<script src="https://cdnjs.cloudflare.com/ajax/libs/colresizable/1.6.0/colResizable-1.6.js"></script>   
    
<div style="border: 2px solid black; height:500px;" id="PersonalityElementsContainer"></div>    
    
</html>    

<script>

var tablename = "Payees"    
    
var userData = {
    "First Name": "John",
    "Last Name": "Doe",
    Address: "123 Any Street",
    Email: "john@example.com",
    Role: "Admin",
    Experience: 7,
    EmployeeID: "Admin00024-7"
};    
    
$.post('PHPFormValidation_JSONString_MySQL.php', {HostName: 'sql100.byetcluster.com', Username: 'if0_41064211', Password: '2FZIvbFxWpK0d', DBName: 'if0_41064211_DoctorsInternetSampleDatabase', TableName: tablename, UserData: JSON.stringify(userData)}, function(data) {
    
    console.log(data);
    
    
    
});    
    
    
</script>    