<!DOCTYPE html>
<html lang="en">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <!-- Meta, title, CSS, favicons, etc. -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Employee Master</title>

    <!-- Bootstrap -->
      <link href="<?= base_url(); ?>vendors/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
      <!-- jquery ui -->
      <link href="<?= base_url(); ?>vendors/jquery/dist/jquery-ui.min.css" rel="stylesheet">
      <!-- Font Awesome -->
      <link href="<?= base_url(); ?>vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
      <!-- NProgress -->
      <link href="<?= base_url(); ?>vendors/nprogress/nprogress.css" rel="stylesheet">
      <!-- iCheck -->
      <link href="<?= base_url(); ?>vendors/iCheck/skins/flat/green.css" rel="stylesheet">
      <!-- Datatables -->
      <link href="<?= base_url(); ?>vendors/datatables.net-bs/css/dataTables.bootstrap.min.css" rel="stylesheet">
      <link href="<?= base_url(); ?>vendors/datatables.net-buttons-bs/css/buttons.bootstrap.min.css" rel="stylesheet">
      <link href="<?= base_url(); ?>vendors/datatables.net-fixedheader-bs/css/fixedHeader.bootstrap.min.css" rel="stylesheet">
      <link href="<?= base_url(); ?>vendors/datatables.net-responsive-bs/css/responsive.bootstrap.min.css" rel="stylesheet">
      <link href="<?= base_url(); ?>vendors/datatables.net-scroller-bs/css/scroller.bootstrap.min.css" rel="stylesheet">
      <!-- Custom Theme Style -->
      <link href="<?= base_url(); ?>build/css/custom.min.css" rel="stylesheet">
      <link href="<?= base_url(); ?>build/css/mycss.css" rel="stylesheet">
  </head>

  <body class="nav-md">
    <div class="container body">
      <div class="main_container">
        <?php include 'sidebar.php'; ?>

        <!-- page content -->
        <div class="right_col" role="main">
          <div class="">
            <div class="page-title">
              <div class="title_left">
              </div>
            </div>

            <div class="clearfix"></div>
            <div id="content_table" class="row">
              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                 <h2 >Employee Master Table</h2> 
                    <ul class="nav navbar-right panel_toolbox">

                      <?php

                        foreach ($userLeftMenuList as $row1) {

                            if ($row1->formName == 'empmasterform') {

                                if ($row1->buttonIDName != '' and $row1->buttonIDName == 'add_form') {

                                    echo '  <li style="float: right;"><a><button id="'.$row1->buttonIDName.'" type="button" style="padding: 5px 15px;" class="btn btn-round btn-default">'.$row1->formButtonName.'</button></a></li>';

                                }

                            }

                        }

      ?>
                    </ul>

                    <div class="clearfix"></div>
                  </div>
                  <div class="x_content">

                    <div class="x_content">
                  <div id="datatable_wrapper" class="dataTables_wrapper form-inline dt-bootstrap no-footer">


                  <div class="col-sm-12">
                  
                  <div class="col-sm-6" style="text-align:right">
                  <label>Employee Status : </label>
                      <select id="empFilterStatus" onchange="FlagListChange=1;$('#close_form1').click();" class="form-control" >
                      <option value="1" selected>Active</option>
                      <option value="0">Inactive</option>
                      <option value="2" >All</option>
                      </select>
                  </div>

                  <!-- <div class="col-sm-6">
                    <input type="text" name="SearchPatientFilter" class="form-control col-md-9 col-xs-12" placeholder="Input Patient Name" id="SearchPatientFilter">&nbsp;
                    <input type="button"  class="btn btn-primary btn-xl" name="searchBtnFilter" id="searchBtnFilter" value="Search">
                  </div> -->
                    
                  </div>
                  </div>
                  </div>




                    <table id="datatable" class="table table-striped table-bordered">
                      <thead>
                        <tr>
                          <th width="5%;">Sr</th>
                          <th width="15%;">Employee Code</th>
                          <th width="20%;">Employee Name</th>
                          <th width="20%;">Department Name</th>
                          <th width="20%;">Designation Name</th>
                          <th width="5%;">Joining Date</th>
                          <th width="5%;">Status</th>
                          <th width="5%;">Action</th>
                        </tr>
                      </thead>
                      <tbody id="tbody">
                        <?php
         $i = 1;
      foreach ($resultdata->result() as $row) {
          ?>
                          <tr id='tableRow' <?php if ($row->agencyemp == 1) { ?>style='color:red' <?php } ?> >
                            <td><?php echo $i; ?></td>
                             <td><?php echo $row->empCode; ?></td>
                            <td><?php echo strtoupper($row->empName)?></td>
                            <td><?php echo $row->departmentName; ?></td>
                            <td><?php echo $row->designationName; ?></td>
                             <td><?php echo date('d-m-Y', strtotime($row->joiningDate)); ?></td>
                            <td><?php

              if ($row->status == 1) {
                  echo 'Active';
              } else {
                  echo 'Inactive';
              }
          ?></td>
                            <td style="text-align:center;">

                       <?php

            foreach ($userLeftMenuList as $row1) {

                if ($row1->formName == 'empmasterform') {

                    if ($row1->buttonIDName == '') {
                        echo '<button id="'.$row->empID.'" type="button" class="btn btn-default btn-xs view_record ">'.$row1->formButtonName.'</button>';

                    }

                }

            }

          ?>

                  
                            </td>
                          </tr>

                        <?php
               $i++;
      }
      ?>  

                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <div class="clearfix"></div>
            <div id="content_form" class="row">
              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                  <div class="x_title">
                 <!--    <h2>User Master Form <small>different form elements</small></h2> -->
                    <ul class="nav navbar-right panel_toolbox">
                      
                      <li style="float: right;"><a ><button id="close_form1" type="button" style="padding: 5px 15px;" class="btn btn-round btn-default">Close</button></a></li>


                                <?php

            foreach ($userLeftMenuList as $row1) {

                if ($row1->formName == 'empmasterform') {

                    if ($row1->buttonIDName != '' and $row1->buttonIDName != ' ' and $row1->buttonIDName != 'add_form') {

                        echo '<li style="float: right;"><a><button id="'.$row1->buttonIDName.'" type="button" style="padding: 5px 15px;" class="btn btn-round btn-default actionButtons">'.$row1->formButtonName.'</button></a></li>';

                    }

                }

            }

      ?>

                    </ul>

                  <div class="col-md-9 col-sm-6 col-xs-12">
                     <ul  id="myTab" class="nav nav-tabs bar_tabs" role="tablist">
                        <li id="personalTab"  role="presentation" class="active" style="width:13%;"><a href="#tab_content-personal" id="personal-tab" role="tab" data-toggle="tab" aria-expanded="true">Personal Details</a>
                        </li>
                         <li role="presentation" class="" style="width:13%;"><a href="#tab_content-work" role="tab" id="work-tab" data-toggle="tab" onclick="setEmpID('work-detail')" aria-expanded="false">Work Details</a>
                        </li> 
                        <li role="presentation" class="" style="width:13%;"><a href="#tab_content-family" role="tab" id="family-tab" data-toggle="tab" onclick="setEmpID('fmly')" aria-expanded="false">Family Details</a>
                        </li> 
                         <li role="presentation" class="" style="width:13%;"><a href="#tab_content-contact" role="tab" id="contact-tab" data-toggle="tab" onclick="setEmpID('contact')" aria-expanded="false">Contact Details</a>
                        </li> 
                         <li role="presentation" class="" style="width:13%;"><a href="#tab_content-account" role="tab" id="account-tab" data-toggle="tab" onclick="setEmpID('account')" aria-expanded="false">Account Details</a>
                        </li> 
                      <li role="presentation" class="" style="width:13%;"><a href="#tab_content-education" role="tab" id="education-tab" data-toggle="tab" onclick="setEmpID('edu')" aria-expanded="false">Education Details</a>
                        </li> 
                         <li role="presentation" class="" style="width:14%;"><a href="#tab_content-document" role="tab" id="document-tab" data-toggle="tab" onclick="setEmpID('docs')" aria-expanded="false">Upload Documents</a>
                        </li> 
                      </ul>
                  </div>

                    <div class="clearfix"></div>
                  </div>
              
                  <div class="x_content">

<!--- *********************** Personal Details ***********************-->


                    <div class="" role="tabpanel" data-example-id="togglable-tabs">
         
                      <div id="myTabContent" class="tab-content">
                        <div role="tabpanel" class="tab-pane fade active in" id="tab_content-personal" aria-labelledby="personal-tab">

                        <form id="master-form" name="empmasterform" onsubmit="return EmpMasterFormSubmit()" class="form-horizontal form-label-left master-form">

                         <!--  <div class="col-md-1">
                          </div> -->

                         <div class="col-md-4">
                          <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="empCode">Employee Code<span class="required"></span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="empCode" id="empCode" autocomplete="off" disabled="disabled" style="text-align:center;" class="form-control col-md-7 col-xs-12">
                                <!--   <input type="text" name="empID" id="empID" autocomplete="off" style="display:none;" disabled="disabled"  class="form-control col-md-7 col-xs-12"> -->
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="empFirstName">First Name<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="empFirstName" id="empFirstName" autocomplete="off" disabled="disabled" style="text-transform:uppercase" tabindex="1"  required="required"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>


                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="empLastName">Last Name<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="empLastName" id="empLastName" autocomplete="off" disabled="disabled" style="text-transform:uppercase"  required="required" tabindex="3"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                           

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="gender">Gender<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <select id="gender" tabindex="5" name="gender" class="form-control" required>
                                <option value="">Select</option>
                                <option value="1">Male</option>
                                <option value="2">Female</option>                            
                               </select>
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="marritalStatus">Marrital Status<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <select id="marritalStatus" tabindex="7" name="marritalStatus" class="form-control" required>
                                <option value="">Select</option>
                                <option value="1">Single</option>
                                <option value="2">Married</option>
                                <option value="3">Divorced</option>
                                <option value="4">Widowed</option>                            
                               </select>
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="dateOfBirth">Date Of Birth<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" tabindex="9" name="dateOfBirth" id="dateOfBirth" autocomplete="off" disabled="disabled"  required="required" class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="adharNo">Adhar Card No<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" tabindex="11" name="adharNo" id="adharNo" autocomplete="off" disabled="disabled" style="text-transform:uppercase"  maxlength="14"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="qualification">Qualification<span ></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                               
                                <select tabindex="13" id="qualification" name="qualification" class="form-control" >
                             <option value="">Select</option>
                               <?php
                 foreach ($educationTypeList->result() as $row1) {
                     ?>
                                   <option value="<?php echo $row1->educationTypeID; ?>"><?php echo $row1->educationTypeName; ?></option>
  
                                  <?php }
                 ?>                            
                            </select>    
                            </div>
                           </div>


                               <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="residentType">Resident Type<span ></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                               
                              <select tabindex="15" id="residentType" name="residentType" class="form-control" >
                              <option value="1">Residential</option>
                              <option value="2">Non-Residential</option>
                                                     
                            </select>    
                            </div>
                           </div>

                       
                          </div>

                         <!--   <div class="col-md-1">
                          </div> -->

                         <div class="col-md-4">

                           <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="empID">Employee ID<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="empID" id="empID" autocomplete="off" disabled="disabled" style="text-transform:uppercase" tabindex="0"   class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                     
                         <!-- <br><br> -->

                          <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="empFatherName">Father Name<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input tabindex="2" type="text" name="empFatherName" id="empFatherName" autocomplete="off" disabled="disabled" style="text-transform:uppercase"  required="required"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>


                         

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="empMotherName">Mother Name<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="empMotherName" id="empMotherName" autocomplete="off" disabled="disabled" style="text-transform:uppercase" tabindex="4"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="Basic">Blood Group<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                               <select tabindex="6" id="bloodGroup" name="bloodGroup" class="form-control" required>
                                <option value="">Select</option>
                                <option value="1">A+</option>
                                <option value="2">A-</option>
                                <option value="3">B+</option>
                                <option value="4">B-</option>
                                <option value="5">AB+</option>
                                <option value="6">AB-</option>
                                <option value="7">O+</option>
                                <option value="8">O-</option> 
                                <option value="9">Rh</option>  
                                <option selected="selected" value="10">NA</option>                          
                               </select>
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="Basic">Spouse Name<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" tabindex="8" name="spouseName" id="spouseName" autocomplete="off" disabled="disabled" style="text-transform:uppercase"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>
                          
                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="dateOfMarriage">Date Of Marriage<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input tabindex="10" type="text" name="dateOfMarriage" id="dateOfMarriage" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="drivingLicenseNo">Pan Card No<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" tabindex="12" name="panNo" id="panNo" autocomplete="off" disabled="disabled" maxlength="10"   class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                             <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="drivingLicenseNo">Driving License No<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="drivingLicenseNo" id="drivingLicenseNo" autocomplete="off" tabindex="14" disabled="disabled" style="text-transform:uppercase" maxlength="15"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                          <div class="form-group">
                          <label for="status" class="control-label col-md-5 col-sm-3 col-xs-12">Status</label>
                          <div class="col-md-7 col-sm-3 col-xs-12">
                            <select id="status" name="status" class="form-control" required>
                              <option value="1">Active</option>
                              <option value="0">Inactive</option>                            
                            </select>
                          </div>
                      </div>


                           


                            

                    </div>

                    <div class="form-group">
                      <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-5">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>


                        </form> 
                          </div>

<!--- *********************** modal ***********************-->

                  

                      

                         <div  id="modal" class="modal fade bs-example-modal-sm" tabindex="-1" role="dialog" aria-hidden="true">
                    <div  class="modal-dialog modal-sm">
                      <div id="modelContent" style="background:seagreen;" class="modal-content">

                        <div class="modal-header">
                          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span>
                          </button>
                          <center>
                          <h4 class="modal-title" style="color:black;" id="myModalLabel2">MESSAGE</h4></center>
                        </div>
                        <div id="modalBody" class="modal-body">
                        <!--   <h4 style="color:red;">Location Successfully Updated.</h4> -->
                        </div>


                       <div id="footer">
                         <!--   <button type="button" class="btn btn-default" data-dismiss="modal">Close</button> -->
                         <!--  <button type="button" class="btn btn-primary">Save changes</button> -->
                        </div>

                      </div>
                    </div>
                  </div>



<!--- ***************** modal for uploaded Doc view *********************-->
  


                  <div  id="modal1" class="modal fade bs-example-modal-lg" tabindex="-1" role="dialog" aria-hidden="true">
                    <div  class="modal-dialog modal-lg">
                      <div id="modelContent1"  class="modal-content">

                        <div class="modal-header">
                          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span>
                          </button>
                          <center>
                          <h4 class="modal-title" style="color:black;" id="myModalLabel">Employee Document</h4></center>
                        </div>
                        <div id="modalBody" class="modal-body">
                      <div style="width: 100%; height: auto;border: 1px solid #4CAF50;">
                         <!--  <img class="img-responsive avatar-view" id="viewDoc" style="width: 100%;height:100%;" src='../EmpDoc/Jellyfish.jpg' alt="profile_img" title="Change the profile"> -->
                    </div>

                        </div>


                       <div id="footer">
                         <!--   <button type="button" class="btn btn-default" data-dismiss="modal">Close</button> -->
                         <!--  <button type="button" class="btn btn-primary">Save changes</button> -->
                        </div>

                      </div>
                    </div>
                  </div>                


<!--- *********************** Work Details ***********************-->                        
                       

                        <div role="tabpanel" class="tab-pane fade" id="tab_content-work" aria-labelledby="work-tab">
                         
                        <form id="master-form" name="empWorkDetailsForm" class="form-horizontal form-label-left master-form" onsubmit="return EmpWorkDetailsFormSubmit()">


                         
                        <!--   <div class="col-md-1">
                          </div> -->

                         <div class="col-md-5">

                           <div class="form-group">
                           
                              <div class="col-md-7 col-sm-3 col-xs-12">
                               <input type="text" name="empWorkDetailID" id="empWorkDetailID" autocomplete="off" disabled="disabled" style="display:none;"  class="form-control col-md-7 col-xs-12 ">
                                 <input type="hidden" name="empID" id="work-empID" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12 ">
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="centerID">Employee Name<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                 <input type="text" disabled="disabled" readonly="readonly"  class="form-control col-md-7 col-xs-12" style="text-transform:uppercase" name="staffName" id="staffName">
                            </div>
                           </div>

                          <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="centerID">Center Name<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                 <select id="centerID" name="centerID" class="form-control" required>
                                 <option value="">Select</option>
                                  <?php
                                  foreach ($centerList->result() as $row1) {
                                      ?>
                                  <option value="<?php echo $row1->centerID; ?>"><?php echo $row1->centerName; ?></option>
  
                                    <?php }
                                  ?>                            
                            </select>
                            </div>
                           </div>

                          <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="departmentID">Department<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                 <select id="departmentID" name="departmentID" class="form-control" required>
                                 <option value="">Select</option>
                               <?php
                                foreach ($departmentList->result() as $row1) {
                                    ?>
                                  <option value="<?php echo $row1->departmentID; ?>"><?php echo $row1->departmentName; ?></option>
  
                                  <?php }
                                ?>                            
                            </select>
                            </div>
                           </div>

                             <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="dateOfMarriage">Date Of Joining<span class="required"></span> </label>
                              <div class="col-md-4 col-sm-3 col-xs-12">
                                <input tabindex="10" type="text" name="joiningDate" id="joiningDate" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>


                          </div>

                          <div class="col-md-1">
                          </div> 

                         <div class="col-md-5">

                          <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="gradeID">Company <span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                              
                             <select id="companyMasterID" name="companyMasterID" class="form-control" required>
                             <option value="">Select</option>
                               <?php
                                  foreach ($companyList->result() as $row1) {
                                      ?>
                                   <option value="<?php echo $row1->companyMasterID; ?>"><?php echo $row1->companyShortName; ?></option>
  
                                  <?php }
                                  ?>                            
                            </select>                            
                           
                            </div>
                           </div>

                           <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="gradeID">Grade <span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                              
                             <select id="gradeID" name="gradeID" class="form-control" required>
                             <option value="">Select</option>
                               <?php
                                  foreach ($gradeList->result() as $row1) {
                                      ?>
                                   <option value="<?php echo $row1->gradeID; ?>"><?php echo $row1->gradeName; ?></option>
  
                                  <?php }
                                  ?>                            
                            </select>                            
                           
                            </div>
                           </div>
                 

                            <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="designationID">Designation <span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                               <select id="designationID" name="designationID" class="form-control" required>
                                <option value="">Select</option>
                               <?php
                                foreach ($designationList->result() as $row1) {
                                    ?>
                                <option value="<?php echo $row1->designationID; ?>"><?php echo $row1->designationName; ?></option>
  
                              <?php }
                                ?>                            
                            </select>
                            </div>
                           </div>

                             <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="allowCL">Allow CL <span class="required">*</span> </label>
                              <div class="col-md-4 col-sm-3 col-xs-12">
                               <select id="allowCL" name="allowCL" class="form-control" required>
                                <option value="">Select</option>
                                <option value="1">Yes</option>
                                <option value="0">No</option>
                                                     
                            </select>
                            </div>
                           </div>

                    
            <!--                 <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="contractStartDate">Contract Start Date<span class="required">*</span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="contractStartDate" id="contractStartDate" autocomplete="off" disabled="disabled"  required="required"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>


                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="contractEndDate">Contract End Date<span class="required">*</span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="contractEndDate" id="contractEndDate" autocomplete="off" disabled="disabled"  required="required"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>


                          <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="contractRenewalDate">Contract Renewal Date<span class="required">*</span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="contractRenewalDate" id="contractRenewalDate" autocomplete="off" disabled="disabled" required="required" class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>


                             <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="dateOfJoining">Date Of Joining<span class="required">*</span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="dateOfJoining" id="dateOfJoining" autocomplete="off" disabled="disabled" required="required"  class="form-control col-md-7 col-xs-12 ">
                            </div>
                           </div>
           
                          
                           
                           

                           

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="probationPeriod">Probation Peroid<span class="required">*</span> </label>
                              <div class="col-md-2 col-sm-3 col-xs-12">
                               <input type="text" name="probationPeriod" id="probationPeriod" maxlength="2" autocomplete="off" disabled="disabled" style="text-align:right;" required="required" class="form-control col-md-7 col-xs-12">
                                  </div>
                                <div class="col-md-4 col-sm-3 col-xs-12">
                               <select id="monthYear" name="monthYear" class="form-control" required>
                                <option value="1">Month</option>
                                <option value="2">Year</option>                            
                               </select>
                               </div>
                         
                           </div> -->

                          </div>








                     <!--    <div class="form-group">
                        <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-5">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>  -->
         <!--            </form>


                   <form id="master-form" name="empFmlDetailsForm" class="form-horizontal form-label-left master-form" onsubmit="return EmpContractDetailsFormSubmit()"> -->
                            <div class="col-md-12">
                             <div class="form-group">
                            
                                 </div>

                                  <div class="form-group">
                                
                                    <div class="col-md-12 col-sm-12 col-xs-12">
                                    
                                       <div class="x_title">
                                         <h4>Contract Details
                                       <button type="button" style="float:right;"  id="addMoreContract" value="" class="btn btn-success "><span class="glyphicon glyphicon-plus" ></span> Contract </button>
                                  </h4>
                                       </div>

                                       <div class="x_content">

                                         <div class="table-responsive" >
                                              <table class="table table-striped jambo_table" id="specificationTable" >
                                                <thead>
                                                  <tr class="headings">                              
                                                    <th class="column-title">Sr </th>
                                                    <th class="column-title">Contract Date </th>
                                                    <th class="column-title">Start Date &nbsp&nbsp&nbsp Years</th>
                                                    <th class="column-title">End Date</th>
                                                    <th class="column-title">Yearly Renewal Dt</th>
                                                     <th class="column-title">Allow Increment</th>
                                                    <th class="column-title">Final Renewal Dt</th>
                                                   
                                                    <th class="column-title">Last Working Day &nbsp&nbsp&nbsp Remark</th>
                                                    <th class="column-title">Action</th>
                                                   
                                                  
                                                    <th></th>
                                                  </tr>
                                                </thead>

                                                <tbody id="contract_tbody">
                                                
                                                </tbody>
                                              </table>
                                            </div>

                                       </div>
                                    
                                   </div>
                                 </div>
                                 </div>

                          <div class="form-group">
                        <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-5">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                            <!--  <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save &  Close</button> -->
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>
                    </form>

                  </div>


<!--- *********************** Family Details ***********************-->



                        <div role="tabpanel" class="tab-pane fade" id="tab_content-family" aria-labelledby="family-tab">

                          <form id="master-form" name="empFmlDetailsForm" class="form-horizontal form-label-left master-form" onsubmit="return EmpFmlDetailsFormSubmit()">
                            <div class="col-md-12">
                             <div class="form-group">
                                    <div class="col-md-1 col-sm-1 col-xs-12">
                                        <input type="hidden" name="empID" id="fmly-empID" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12 ">
                                      
                                    </div>
                                 </div>

                                  <div class="form-group">
                                
                                    <div class="col-md-12 col-sm-12 col-xs-12">
                                    
                                       <div class="x_title">
                                         <h4>Family Details
                                           <button type="button" style="float:right;"  id="addMoreFam" value="" class="btn btn-success "><span class="glyphicon glyphicon-plus" ></span> Add </button>
                                         </h4>
                                       </div>

                                       <div class="x_content">

                                         <div class="table-responsive" >
                                              <table class="table table-striped jambo_table" id="specificationTable" >
                                                <thead>
                                                  <tr class="headings">                              
                                                    <th class="column-title">Sr </th>
                                                    <th class="column-title"> Name </th>
                                                     <th class="column-title">Relation</th>
                                                      <th class="column-title">Address</th>
                                                      <th class="column-title">Mobile No</th>
                                                    <th class="column-title">Action</th>
                                                   
                                                  
                                                    <th></th>
                                                  </tr>
                                                </thead>

                                                <tbody id="family_tbody">
                                                
                                                </tbody>
                                              </table>
                                            </div>

                                       </div>
                                    
                                   </div>
                                 </div>
                                 </div>

                          <div class="form-group">
                        <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-5">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>
                    </form>
                  </div>


<!--- *********************** Contact Details ***********************-->                        

              <div role="tabpanel" class="tab-pane fade" id="tab_content-contact" aria-labelledby="contact-tab">
              <form id="master-form" name="empContactDetailsForm" class="form-horizontal form-label-left master-form" onsubmit="return EmpContactDetailsFormSubmit()">


               

                         <div class="col-md-5">

                           <input type="text" name="empContactDetailID" id="empContactDetailID" autocomplete="off" disabled="disabled" style="display:none;"  class="form-control col-md-7 col-xs-12 ">
                              <input type="hidden" name="empID" id="contact-empID" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12 ">


                          <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="Basic">Mobile No 1<span class="required">*</span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="mobNo1" id="mobNo1" autocomplete="off" disabled="disabled" style="text-align:right;" required="required" maxlength="10"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>


                             <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="Basic">Mobile No 2<span class="required"></span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="mobNo2" id="mobNo2" autocomplete="off" disabled="disabled" style="text-align:right;"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                         

                           

                          
                            <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="Basic"> Home State<span class="required">*</span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                 <select id="stateID" name="stateID" class="form-control" required>
                                 <option value="">Select</option>
                                  <?php
                                  foreach ($stateList->result() as $row1) {
                                      ?>
                                  <option value="<?php echo $row1->stateID; ?>"><?php echo $row1->stateName; ?></option>
  
                                    <?php
                                  }
      ?>                            
                            </select>
                            </div>
                           </div>
                          

                            <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="Basic">Current Address<span class="required">*</span> </label>
                              <div class="col-md-8 col-sm-3 col-xs-12">
                                <textarea  name="currentAddress" id="currentAddress" class="form-control col-md-8 col-xs-12" rows="3"></textarea>
                                  <input type="checkbox" id="getCenterAddr" class="icheckbox_flat-green"  name="getCenterAddr"><label>Same As Center Address</label>
                              
                            </div>

                           </div>

                           

                            <div class="form-group">
                            <label class="control-label col-md-4 col-sm-3 col-xs-12" for="Basic">Pincode<span class="required">*</span> </label>
                              <div class="col-md-4 col-sm-3 col-xs-12">
                                <input type="text" name="currentPincode" id="currentPincode" autocomplete="off" disabled="disabled" style="text-align:right;"  required="required" maxlength="6" class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                          </div>

                           <div class="col-md-1">
                          </div>

                         <div class="col-md-5">

                          <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="Basic">Email ID<span class="required"></span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="emailID1" id="emailID1" autocomplete="off" disabled="disabled" style="text-align:right;"   class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>
                       
                        

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="Basic">Residence No <span class="required"></span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="residenceNo1" id="residenceNo1" autocomplete="off" disabled="disabled" style="text-align:right;" maxlength="10"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>
                          
                          

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="Basic">Home City<span class="required">*</span> </label>
                              <div class="col-md-5 col-sm-3 col-xs-12">
                                <input type="text" name="city" id="city" autocomplete="off" disabled="disabled"  required="required" class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="Basic">Permanent Address<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <textarea name="permanentAddress" id="permanentAddress" class="form-control col-md-7 col-xs-12" rows="3"></textarea>
                                 <input type="checkbox"  id="copyCurrentAddr" class="icheckbox_flat-green"  name="copyCurrentAddr"><label>Same As Current Address</label>
                               
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="Basic">Pincode<span class="required">*</span> </label>
                              <div class="col-md-4 col-sm-3 col-xs-12">
                                <input type="text" name="permanentPincode" id="permanentPincode" autocomplete="off" disabled="disabled" style="text-align:right;" maxlength="6" required="required"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>
                       </div>
                         <div class="form-group">
                        <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-5">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>
                        </form>
                        </div>

 <!-- ****************************  Bank Details ***********************-->

          <div role="tabpanel" class="tab-pane fade" id="tab_content-account" aria-labelledby="account-tab">



                     <div class="col-md-9 col-sm-6 col-xs-12">
                     <ul  id="myTab1" class="nav nav-tabs bar_tabs" role="tablist">
                        <li id="bankTab"  role="presentation" class="active" ><a href="#tab_content-bank" id="bank-tab" role="tab" data-toggle="tab" aria-expanded="true">Bank Details</a>
                        </li>
                         <li id="PFTab"  role="presentation" class="" ><a href="#tab_content-pf" role="tab" id="PF-tab" data-toggle="tab"  aria-expanded="false">PF Details</a>
                        </li> 
                      </ul>
                      </div>


                      <div class="" role="tabpanel" data-example-id="togglable-tabs">
         
                      <div id="myTabContent1" class="tab-content">

                      <div role="tabpanel" class="tab-pane fade" id="tab_content-bank" aria-labelledby="bank-tab">
                         
                        <form id="master-form" name="empBankDetailsForm" class="form-horizontal form-label-left master-form" onsubmit="return EmpBankDetailsFormSubmit()">


                         
                          <div class="col-md-1">
                              <input type="text" name="empBankDetailID" id="empBankDetailID" autocomplete="off" disabled="disabled" style="display:none;"  class="form-control col-md-7 col-xs-12 ">
                              <input type="hidden" name="empID" id="bank-empID" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12 ">
                          </div>

             

                           <div class="col-md-3">
                          </div>

                         <div class="col-md-6">

                     
                       
                          <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="bankName">Bank Name<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <select  class="form-control col-md-7 col-xs-12" name="bankName" id="bankName">
                                  <option value="" selected="selected">Select</option>
                                   <option value="2" selected="selected">Federal Bank</option>
                                    <option value="1" selected="selected">HDFC Bank</option>
                                </select>
                            </div>
                           </div>

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="bankBranch">Branch<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="bankBranch" id="bankBranch" autocomplete="off" disabled="disabled" maxlength="50" class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>
                          
                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="IFSCCode">IFSC Code<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                               <input type="text" name="IFSCCode" id="IFSCCode" autocomplete="off" disabled="disabled" maxlength="11"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                           

                            <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="bankAccNo">Account No<span class="required">*</span> </label>
                              <div class="col-md-7 col-sm-3 col-xs-12">
                                <input type="text" name="bankAccNo" id="bankAccNo" autocomplete="off" disabled="disabled" maxlength="16" class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>
                        </div>



                         <div class="form-group">
                        <div class="col-md-4 col-sm-4 col-xs-12 col-md-offset-3">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>

                        </form>
                        </div>


                        <div role="tabpanel" class="tab-pane fade" id="tab_content-pf" aria-labelledby="pf-tab">

                               <form id="master-form" name="empPFDetailsForm" class="form-horizontal form-label-left master-form" onsubmit="return EmpPFDetailsFormSubmit()">


                         
                          <div class="col-md-1">
                              <input type="text" name="empPFDetailID" id="empPFDetailID" autocomplete="off" disabled="disabled" style="display:none;"  class="form-control col-md-7 col-xs-12 ">
                              <input type="hidden" name="empID" id="pf-empID" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12 ">
                          </div>

             

                           <div class="col-md-1">
                          </div>

                         <div class="col-md-6">

                     
                        <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="UANNo">UAN No<span class="required">*</span> </label>
                              <div class="col-md-4 col-sm-3 col-xs-12">
                                <input type="text" name="UANNo" id="UANNo" autocomplete="off" disabled="disabled"  required="required" maxlength="14" class="form-control col-md-7 col-xs-12">
                            </div>
                        </div>

                          <div class="form-group">
                            <label class="control-label col-md-5 col-sm-3 col-xs-12" for="PFEnrollmentDate">PF Enrollment Date<span class="required">*</span> </label>
                              <div class="col-md-4 col-sm-3 col-xs-12">
                                <input type="text" name="PFEnrollmentDate" id="PFEnrollmentDate" autocomplete="off" disabled="disabled" required="required" maxlength="10"  class="form-control col-md-7 col-xs-12">
                            </div>
                           </div>

                       </div>



                        <div class="form-group">
                        <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-2">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>


                        </form>

                        </div>

                        </div>
                        </div>

                        </div>


<!--- *********************** Education Details ***********************-->

                         <div role="tabpanel" class="tab-pane fade" id="tab_content-education" aria-labelledby="education-tab">
                            <form id="master-form" name="empEduDetailsForm" class="form-horizontal form-label-left master-form" onsubmit="return EmpEduDetailsFormSubmit()">

                            <div class="col-md-12">
                             <div class="form-group">
                                    <div class="col-md-1 col-sm-1 col-xs-12">
                                        <input type="hidden" name="empID" id="edu-empID" autocomplete="off" disabled="disabled"   class="form-control col-md-7 col-xs-12 ">
                                      
                                    </div>
                              </div>


                                  <div class="form-group">
                                 
                                    <div class="col-md-12 col-sm-12 col-xs-12">
                                    
                                       <div class="x_title">
                                         <h4>Education Details
                                           <button type="button" style="float:right;"  id="addMoreEdu" value="" class="btn btn-success "><span class="glyphicon glyphicon-plus" ></span> Add </button>
                                         </h4>
                                       </div>

                                       <div class="x_content">

                                         <div class="table-responsive" >
                                              <table class="table table-striped jambo_table" id="specificationTable" >
                                                <thead>
                                                  <tr class="headings">                              
                                                    <th class="column-title">Sr </th>
                                                    <th class="column-title"> Education Type </th>
                                                    <th class="column-title">Institution Name</th>
                                                    <th class="column-title">Location</th>
                                                    <th class="column-title">Action</th>
                                                    <th></th>
                                                  </tr>
                                                </thead>

                                                <tbody id="education_tbody">
                                                
                                                </tbody>
                                              </table>
                                            </div>

                                       </div>
                                    
                                   </div>
                                 </div>
                                 </div>

                                  <div class="form-group">
                        <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-5">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Save</button>
                          <button type="reset" class="btn btn-danger">Cancel</button>
                        </div>
                      </div>



                         </form>
                        </div>




 <!-- *********************** Document Upload Details ***********************-->

                         <div role="tabpanel" class="tab-pane fade" id="tab_content-document" aria-labelledby="upload-tab">
                         
                          <form id="master-form1" name="empDocDetailsForm" class="form-horizontal form-label-left master-form">
                            <div class="col-md-12">
                             <div class="form-group">
                                    <div class="col-md-1 col-sm-1 col-xs-12">
                                      
                                      
                                    </div>
                                 </div>
                              </div>

                                <br><br>
                                <div class="form-group">
                                <div style="display:none;" class="col-md-12 col-sm-1 col-xs-12"  id="myDIV">
                            
                                    <div class="col-md-1">
                                   <div class="form-group">
                                     <div class="col-md-1 col-sm-3 col-xs-12">
                                      <input type="text" style="display:none;" id="docs-empID" name="empID">
                          
                                      </div>
                                    </div>
                                </div>

                                 <div class="col-md-5">
                                   <div class="form-group">
                                     <label class="control-label col-md-4 col-sm-3 col-xs-12" for="Basic">Document Type<span class="required">*</span> </label>
                                     <div class="col-md-8 col-sm-3 col-xs-12">
                                      
                                      <select id="docTypeID" name="docTypeID" class="form-control" required>
                                      <?php
      foreach ($docTypeList->result() as $row1) {
          ?>
                                          <option value="<?php echo $row1->docTypeID; ?>"><?php echo $row1->docTypeName; ?></option>
          
                                        <?php }
      ?>                            
                                        </select>
                                      </div>
                                    </div>
                                </div>
                     
                     <div class="col-md-4">
                      <div class="form-group" >
                        <label class="control-label col-md-5 col-sm-3 col-xs-12" for="image-upload">Upload Image<span class="required">*</span>
                        </label>
                          <div class="col-md-6 col-sm-6 col-xs-12" >
                            <div class="product-img-list">
                             <div class="item form-group" >
                               <input type="file" id="image" name="userfile" required="required" onchange="setFileName(this.value)"  size="20" />
                               <input type="hidden" name="imageName" id="imageName">

                              </div>
                              </div>
                             </div>
                           </div>
                          </div>

         

                   <div class="col-md-12">
                   <br>
                   <center>
                      <div class="form-group">
                        <div class="col-md-6 col-sm-6 col-xs-12 col-md-offset-3">
                          <button id="submit_main_form" type="submit" name="submit" class="btn btn-success">Upload</button>
                        </div>
                      </div>
                      </center>
                    </div>
                    </form>


                            </div>
                          </div>

<script>
function myFunction() {
    var x = document.getElementById("myDIV");
    if (x.style.display === "none") {
        x.style.display = "block";
    } else {
        x.style.display = "none";
    }
}


function setEmpID(value)
{

if (value=='work-detail') {
document.getElementById("work-empID").value=document.getElementById("empID").value;
var firstname=document.getElementById("empFirstName").value;
var fathername=document.getElementById("empFatherName").value;
var lastname=document.getElementById("empLastName").value;
$('#staffName').val(firstname+' '+fathername+' '+lastname);

}
if (value=='fmly') {
 document.getElementById("fmly-empID").value=document.getElementById("empID").value;
}

if (value=='contact') {
 document.getElementById("contact-empID").value=document.getElementById("empID").value;
}

if (value=='account') {

   $('ul li.active').removeClass('active');
   $('Div [role="tabpanel"]').removeClass("active in");

   $('li#bankTab').addClass("active");
   $('#tab_content-bank').addClass("active in");

 document.getElementById("bank-empID").value=document.getElementById("empID").value;
 document.getElementById("pf-empID").value=document.getElementById("empID").value;
}

if (value=='edu') {
 document.getElementById("edu-empID").value=document.getElementById("empID").value;
}
if (value=='docs') {
 document.getElementById("docs-empID").value=document.getElementById("empID").value;
}
}
</script>

                                  <div class="form-group">
                                 
                                    <div class="col-md-12 col-sm-12 col-xs-12">
                                    
                                       <div class="x_title">
                                         <h4>Document Details
                                           <button type="button" style="float:right;" onclick="myFunction()" id="addMoreDoc1" name="addButton" value="" class="btn btn-success "><span class="glyphicon glyphicon-plus" ></span> Add </button>
                                         </h4>
                                       </div>

                                       <div class="x_content">

                                         <div class="table-responsive" >
                                              <table class="table table-striped jambo_table" id="specificationTable" >
                                                <thead>
                                                  <tr class="headings">                              
                                                    <th class="column-title">Sr </th>
                                                    <th class="column-title">Document Type </th>
                                                     <th class="column-title">Document Name</th>
                                                    <th class="column-title">Action</th>
                                                    <th></th>
                                                  </tr>
                                                </thead>

                                                <tbody id="document_tbody">
                                                
                                                </tbody>
                                              </table>
                                            </div>

                                       </div>
                                    
                                   </div>
                                 </div>
                                 </div>

                                      <div id="modal5" style="background:none;position: absolute;top: 45%;left: 45%;width: 64px;height: 64px;padding:10px 10px 0px;border: 3px solid #ababab;box-shadow:1px 1px 10px #ababab;border-radius:20px;background-color: white;text-align:center;" class="modal fade bs-example-modal-lg1" tabindex="-1" role="dialog" aria-hidden="true" >  
            <img style="margin-left:7px;" id="loader" src="images/loading.gif" />
          </div> 


                     

                        </div>
                      </div>
                    </div>

                  </div>
                </div>

              </div>
            </div>

          </div>
        </div>
        <!-- /page content -->

        <!-- footer content -->
      <!--   <footer>
          <div class="pull-right">
            Desinged & Developed by <a href="#">Starbiz Solutions</a>
          </div>
          <div class="clearfix"></div>
        </footer> -->
        <!-- /footer content -->

 
      </div>
    </div>
    
    <!-- jQuery -->
      <script src="<?= base_url(); ?>vendors/jquery/dist/jquery.min.js"></script>
      <script src="<?= base_url(); ?>vendors/jquery/dist/jquery-ui.min.js"></script>
      <!-- Bootstrap -->
      <script src="<?= base_url(); ?>vendors/bootstrap/dist/js/bootstrap.min.js"></script>
      <!-- FastClick -->
      <script src="<?= base_url(); ?>vendors/fastclick/lib/fastclick.js"></script>
      <!-- NProgress -->
      <script src="<?= base_url(); ?>vendors/nprogress/nprogress.js"></script>
      <!-- iCheck -->
      <script src="<?= base_url(); ?>vendors/iCheck/icheck.min.js"></script>
      <!-- Datatables -->
      <script src="<?= base_url(); ?>vendors/datatables.net/js/jquery.dataTables.min.js"></script>
      <script src="<?= base_url(); ?>vendors/datatables.net-bs/js/dataTables.bootstrap.min.js"></script>





  <!-- bootstrap-datetimepicker -->    
  


     <script src="<?= base_url(); ?>vendors/bootstrap-daterangepicker/daterangepicker.js"></script>

<!--        <script src="<?= base_url(); ?>vendors/bootstrap-datetimepicker/build/js/bootstrap-datetimepicker.min.js"></script> -->


      <!-- Custom Theme Scripts -->
      <script src="<?= base_url(); ?>build/js/custom.min.js"></script>
   <!--    <script src="<?= base_url(); ?>build/js/myjs.js"></script> -->
      <!-- Datatables -->
    <script>
      $(document).ready(function() {
        var handleDataTableButtons = function() {
          if ($("#datatable-buttons").length) {
            $("#datatable-buttons").DataTable({
              dom: "Bfrtip",
              buttons: [
                {
                  extend: "copy",
                  className: "btn-sm"
                },
                {
                  extend: "csv",
                  className: "btn-sm"
                },
                {
                  extend: "excel",
                  className: "btn-sm"
                },
                {
                  extend: "pdfHtml5",
                  className: "btn-sm"
                },
                {
                  extend: "print",
                  className: "btn-sm"
                },
              ],
              responsive: true
            });
          }
        };

        TableManageButtons = function() {
          "use strict";
          return {
            init: function() {
              handleDataTableButtons();
            }
          };
        }();

        $('#datatable').dataTable();

        $('#datatable-keytable').DataTable({
          keys: true
        });

        $('#datatable-responsive').DataTable();

        $('#datatable-scroller').DataTable({
          ajax: "js/datatables/json/scroller-demo.json",
          deferRender: true,
          scrollY: 380,
          scrollCollapse: true,
          scroller: true
        });

        $('#datatable-fixed-header').DataTable({
          fixedHeader: true
        });

        var $datatable = $('#datatable-checkbox');

        $datatable.dataTable({
          'order': [[ 1, 'desc' ]],
          'columnDefs': [
            { orderable: true, targets: [0] }
          ]
        });
        $datatable.on('draw.dt', function() {
          $('input').iCheck({
            checkboxClass: 'icheckbox_flat-green'
          });
        });

        
        var FlagListChange=0;
        TableManageButtons.init();
       

//script for text box validation allow only numbers with spacebar keycode 32

        $("#adharNo").keydown(function (e) {
        // Allow: backspace, delete, tab, escape, enter and .
        if ($.inArray(e.keyCode, [46, 32, 8, 9, 27, 13, 110, 190]) !== -1 ||
             // Allow: Ctrl+A, Command+A
            (e.keyCode === 65 && (e.ctrlKey === true || e.metaKey === true)) || 
             // Allow: home, end, left, right, down, up
            (e.keyCode >= 35 && e.keyCode <= 40)) {
                 // let it happen, don't do anything
                 return;
        }
        // Ensure that it is a number and stop the keypress
        if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) && (e.keyCode < 96 || e.keyCode > 105)) {
            e.preventDefault();
        }
    });


/*      $("#datatable").dataTable({
      "aaSorting": [ [1,'desc'] ]
      });*/

      });
    </script>
    <!-- /Datatables -->
    <script>

      function EmpMasterFormSubmit()
      {


              event.preventDefault();
              var formdata = $("form[name=empmasterform]").serialize();
                $('#modal5').modal('show'); 
             
                       $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empMasterAdd",
                    data: formdata,
                    success: function(result) {
                       $('#modal5').modal('hide');


                    //alert(result);
                       if (result != 0 &&  result!="Updated") {

                       // alert('inside');
                      // alert(result);

                        var empCode=result.substring(0,8);
                        var empID=result.substring(8);

                       // alert(empCode);
                       // alert(empID);

                        document.getElementById("empCode").value=empCode;
                        document.getElementById("empID").value=empID;

                        $('#modal').modal('show');
                        $("#modelContent").removeAttr("style");
                        $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                          
                           FlagListChange=1;
                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee  Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                             FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Add/Update Employee Details.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                        
                       }
                    } ,
                    error:function(result) {
                          $('#modal5').modal('hide');
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
                })     

      }




    function EmpWorkDetailsFormSubmit()
    {
       event.preventDefault();

        var empid=document.getElementById('work-empID').value;
        if(!empid)
        {
          alert('Fill Up Employee Personal Details First');
          return;
        }
         
             
              var formdata = $("form[name=empWorkDetailsForm]").serialize();

                       $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empWorkDetailsAdd",
                    data: formdata,
                    success: function(result) {
                   // alert(result);
                    
                       if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Work Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                          document.getElementById("empWorkDetailID").value=result;
                           FlagListChange=1;
                           //window.location.assign("http://192.168.1.4/chaitanya/admin/empSalaryMasterForm");

                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee Work Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                        
                          
                             FlagListChange=1;
                       }else{

                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Add/Update Employee Work Details.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                         /*alert('Unable To Add New Location Details');*/
                       }
                    } ,
                    error:function(result) {
                        // alert(result);
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
                })        
        }


   /* }*/



  function EmpFmlDetailsFormSubmit()
    {

              event.preventDefault();
              var formdata = $("form[name=empFmlDetailsForm]").serialize();

                       $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empFamilyDetailsAdd",
                    data: formdata,
                    success: function(result) {
                      //alert(result);
                    
                       if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Family Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                        
                           FlagListChange=1;
                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee Family Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                             FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Add Employee First.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                       }
                    } ,
                    error:function(result) {
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
                })        


    }


      function EmpContactDetailsFormSubmit()
    {
        
              event.preventDefault();
              var formdata = $("form[name=empContactDetailsForm]").serialize();
             

                       $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empContactDetailsAdd",
                    data: formdata,
                         success: function(result) {
                        
                       if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Contact Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                          document.getElementById("empContactDetailID").value=result;
                           FlagListChange=1;
                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee Contact Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                        
                           
                             FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Add/Update Employee Contact Details.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                         /*alert('Unable To Add New Location Details');*/
                       }
                    }  ,
                    error:function(result) {
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
                })        


    }






    function EmpBankDetailsFormSubmit()
    {
        
              event.preventDefault();
              var formdata = $("form[name=empBankDetailsForm]").serialize();

                       $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empBankDetailsAdd",
                    data: formdata,
                         success: function(result) {
                        
                       if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Bank Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                          document.getElementById("empBankDetailID").value=result;
                           FlagListChange=1;
                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee Bank Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                        
                           
                             FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Add/Update Employee Bank Details.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                         /*alert('Unable To Add New Location Details');*/
                       }
                    }  ,
                    error:function(result) {
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
                })        


    }


  function EmpPFDetailsFormSubmit()
    {
       
              event.preventDefault();
              var formdata = $("form[name=empPFDetailsForm]").serialize();

                       $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empPFDetailsAdd",
                    data: formdata,
                         success: function(result) {
                        
                       if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee PF Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                          document.getElementById("empPFDetailID").value=result;
                           FlagListChange=1;
                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee PF Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                        
                           
                             FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Add/Update Employee PF Details.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                         /*alert('Unable To Add New Location Details');*/
                       }
                    }  ,
                    error:function(result) {
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
                })        


    }


     function EmpEduDetailsFormSubmit()
    {
        
              event.preventDefault();
              var formdata = $("form[name=empEduDetailsForm]").serialize();

                  $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empEducationDetailsAdd",
                    data: formdata,
                    success: function(result) {
                  
                       if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Education Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                        
                           FlagListChange=1;
                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee Education Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                        
                          
                             FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Add/Update Employee Family Details.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                         /*alert('Unable To Add New Location Details');*/
                       }
                    } ,
                    error:function(result) {
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                    }
                })        
    }

    function setFileName(imageName)
    {

      document.getElementById('imageName').value=imageName;
    }


      $(document).on("submit", "#master-form1", function (event) {
              event.preventDefault();         
              var formdata = new FormData(this);
              
            
              $.ajax({
                  url:"<?= base_url(); ?>index.php/empDocumentsDetailsAdd",                  
                  data: formdata,
                  cache: false,
                  contentType: false,
                  processData: false,
                  type: 'POST',
                  success: function(result) {



                     if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Document Uploaded Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';

                         
                          var skillsSelect = document.getElementById("docTypeID");
                          var fileType = skillsSelect.options[skillsSelect.selectedIndex].text;
                        
                          var fileName1=document.getElementById('imageName').value;
                          var parts = fileName1.split("\\");
                          var fileName = parts[2];
                        
                      

                         
                            var r =$("#document_tbody tr").length+1;

                                  newtr = "<tr id="+r+" class='even pointer'><td style='width:5%;'>"+r+"</td><td style='width:40%;'>"+fileType+"</td><td style='width:40%;'>"+fileName+"</td><td style='width:15%;'><button  class='btn btn-sm btn-default view-member' name='view-member' onclick='viewDocument(this.id)' id="+fileName+" type='button' title='View'><i class='fa fa-eye'></i></button><button  class='btn btn-sm btn-default delete-member' name='delete-member' id="+result+" type='button' title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                                $("#document_tbody").append(newtr);
                        
                           FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Upload Employee Document.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                        
                       }
               
       

                  } , error:function(result) {
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
              });



      });








  /*   function EmpDocDetailsFormSubmit()
       {
        
             
               var formdata = new FormData("form[name=empDocDetailsForm]");

                       $.ajax ({
                   url: "<?= base_url(); ?>index.php/empDocumentsDetailsAdd",
                   data: formdata,
                   cache: false,
                   contentType: false,
                   processData: false,
                   async: false,
                   type: 'POST',
                    success: function(result) {
                      alert("success-"+result);
                       if (result >= 1) {
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<h4 style="color:black;">Employee Education Details Added Successfully.</h4>';
                           document.getElementById("footer").innerHTML='';
                        
                           FlagListChange=1;
                       }else if(result == 'Updated'){
                            $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                          document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Employee Education Details Updated Successfully.</h4></center>';
                            document.getElementById("footer").innerHTML='';
                        
                            
                             FlagListChange=1;
                       }else{
                           $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Add/Update Employee Family Details.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                       
                       }
                    } ,
                    error:function(result) {
                      alert("error-"+result);
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
                })        


    }*/



  function formatDate (input) 
  {
      var datePart = input.match(/\d+/g),
      year = datePart[0], // get only two digits
      month = datePart[1], day = datePart[2];
      return day+'-'+month+'-'+year;
  }

    function formatDate1(input) 
  {

      var dd = input.getDate();
      var mm = input.getMonth()+1; //January is 0!
      var yy=input.getFullYear();
      return dd+'-'+mm+'-'+yy;

  }


      $(document).on("click", ".view_record", function () {          
          var rowid = $(this).prop('id');
              var specificationcount=1;
                         var cntrDtl=[];
                         var fmlDtl=[];
                         var eduDtl=[];
                         var docDtl=[];
          $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/fetchEmpDetails",
                    // cache: false,
                    data: "empID=" + rowid,
                    success: function(newresultdata) {




  /*  ------------- selecting first tab by default ----------------------*/
                     
                      $('ul li.active').removeClass('active');
                      $('li#personalTab').addClass("active");
                      $('Div [role="tabpanel"]').removeClass("active in");
                      $('#tab_content-personal').addClass("active in");

                      $("#family_tbody").empty();
                      $("#contract_tbody").empty();
                      $("#education_tbody").empty();
                      $("#document_tbody").empty();
                
                  

  /*  ------------------------  end  -------------------------------*/
   

                      $.each($.parseJSON(newresultdata), function() {
                       
                            

          /*  ------------- personal details start ----------------------*/
                       
                        $("#empID").val(rowid);
                        $("#empCode").val(this.empCode);
                        $("#empFirstName").val(this.empFirstName);
                        $("#empLastName").val(this.empLastName);
                        $("#empFatherName").val(this.empFatherName);
                        $("#empMotherName").val(this.empMotherName);
                        $("#gender").val(this.gender);
                        $("#bloodGroup").val(this.bloodGroup);
                        $("#marritalStatus").val(this.marritalStatus);
                        $("#spouseName").val(this.spouseName);
                        $("#dateOfBirth").val(formatDate(this.dateOfBirth));
                        if(this.dateOfMarriage=='0000-00-00')
                        {

                        }
                        else
                        {
                           $("#dateOfMarriage").val(formatDate(this.dateOfMarriage));
                        }
                       
                        $("#adharNo").val(this.adharNo);
                        $("#panNo").val(this.panNo);
                        $("#drivingLicenseNo").val(this.drivingLicenseNo);
                        $("#qualification").val(this.qualification);
                        $("#residentType").val(this.residentType);


                          var filtervalue = this.status; 
                           $("#status option").filter(function() {
                               return $(this).val() == filtervalue; 
                            }).prop('selected', true);

      /*  ------------- Work details start ----------------------*/

                       
                        document.getElementById("empWorkDetailID").value=this.empWorkDetailID;
                       
                        
                        $("#work-empID").val(rowid);
                        $("#centerID").val(this.centerID);
                        $("#companyMasterID").val(this.companyMasterID);
                        
                        $("#gradeID").val(this.gradeID);
                        $("#designationID").val(this.designationID);
                        $("#departmentID").val(this.departmentID);
                        var joiningDate1=formatDate(this.joiningDate);
                        $("#joiningDate").val(joiningDate1);
                        $('#allowCL').val(this.allowCL);
                       // alert(this.allowCL);


  /*  ---------------------------- Contract details start ----------------------------------*/

           if (cntrDtl.indexOf(this.empContractDetailID)>=0 || this.empContractDetailID==null || this.cntStatus==2)
                        {

                          //do nothing
                        }
                        else
                        {
                          //alert(this.empContractDetailID);
                         
                          cntrDtl.push(this.empContractDetailID);
                          var r =$("#contract_tbody tr").length+1;

                          var contractDate=formatDate(this.contractDate);
                          var contractStartDate=formatDate(this.contractStartDate);
                          var contractEndDate=formatDate(this.contractEndDate);
                          var contractRenewalDate=formatDate(this.contractRenewalDate);
                          var incrementDate=formatDate(this.incrementDate);
                          if(this.lastWorkingDate)
                          {
                            if(this.lastWorkingDate=='1970-01-01')
                            {
                              var lastWorkingDate='';
                            }
                            else
                            {
                               var lastWorkingDate=formatDate(this.lastWorkingDate);
                            }
                           
                          }
                          else
                          {
                            var lastWorkingDate='';
                          }
                          
                         
                        



                          newtr = "<tr id="+r+" class='even pointer'><td style='width:3%;'>"+r+"</td><td style='width:10%;'><input type='hidden' name='empContractDetailID[]' value="+this.empContractDetailID+"><input type='text' required maxlength='10' style='width:100%;' name='contractDate[]' disabled id='contractDate"+r+"' class='contractDate' value="+contractDate+"> </td><td style='width:16%;'><input type='text' required maxlength='10' style='width:60%;' name='contractStartDate[]' id='contractStartDate"+r+"' disabled value="+contractStartDate+"  class='contractStartDate'>&nbsp <select disabled id='Year"+this.empContractDetailID+"' name='cntYear[]'><option value='1'>1</option><option value='2'>2</option></select> </td><td style='width:10%;'> <input type='text' disabled required maxlength='10' style='width:100%;' name='contractEndDate[]' value="+contractEndDate+"  onchange='setRenewalDate("+r+")' id='contractEndDate"+r+"' class='contractEndDate'></td><td style='width:10%;'><input type='text' disabled required maxlength='10' style='width:100%;' name='incrementDate[]'  id='incrementDate"+r+"' class='incrementDate'  value="+incrementDate+"></td><td style='width:5%;'> <input type='checkbox' disabled  style='width:100%;' name='isIncrement[]'  id='isIncrement"+r+"'></td><td style='width:10%;'><input type='text' disabled required maxlength='10' style='width:100%;' class='contractRenewalDate' value="+contractRenewalDate+" name='contractRenewalDate[]' id='contractRenewalDate"+r+"'></td><td style='width:30%;'><input type='text'  maxlength='10' style='width:30%;' name='lastWorkingDate[]' id='lastWorkingDate"+r+"' class='lastWorkingDate'  disabled value="+lastWorkingDate+"> <input type='text'  style='width:60%;' name='remark[]' id='remark"+r+"' value='"+this.remark+"' disabled='disabled' ><input type='hidden' name='status[]' value='"+this.cntstatus+"' id='cntStatus"+r+"'></td><td style='width:10%;'><button  class='btn btn-sm btn-default delete-member' name='delete-member' id="+r+" type='button' disabled  title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                     
                            $("#contract_tbody").append(newtr);
                           // alert(this.contractType);

                            $("#Year"+this.empContractDetailID).val(this.contractType); 

                           // alert(this.isIncrement); 
                           // alert("r"+r);

                             if(this.isIncrement==1)
                            {
                              $("#isIncrement"+r).prop("checked", true);
                          
                            }




                             $( function() {
           $(".contractDate,.contractStartDate,.incrementDate,.contractEndDate,.contractRenewalDate,.dateOfJoining,.lastWorkingDate,.datepick" ).datepicker({
             changeMonth: true,
             changeYear: true,
             yearRange: "-25:+2",
             dateFormat: 'dd-mm-yy'
           });
         } );
                         
                            
                        }
  
      /*  ------------- contact details start ----------------------*/                     

                        $("#mobNo1").val(this.mobNo1);
                        $("#mobNo2").val(this.mobNo2);
                        $("#residenceNo1").val(this.residenceNo1);
                        $("#emailID1").val(this.emailID1);
                        $("#stateID").val(this.stateID);
                        $("#city").val(this.city);
                        $("#currentAddress").val(this.currentAddress);
                        $("#permanentAddress").val(this.permanentAddress);
                        $("#permanentPincode").val(this.permanentPincode);
                        $("#currentPincode").val(this.currentPincode);



/*  ----------------------- Account details start ----------------------------------*/   

                    /* --------- bank details  ---------     */   



                        $("#empBankDetailID").val(this.empBankDetailID);
                        $("#bank-empID").val(this.empID);
                        $("#bankName").val(this.bankName);
                        $("#bankBranch").val(this.bankBranch);
                        $("#residenceNo2").val(this.residenceNo2);
                        $("#IFSCCode").val(this.IFSCCode);
                        $("#bankAccNo").val(this.bankAccNo);



                      /* --------- employee pf details  ---------     */     
                       
                        $("#empPFDetailID").val(this.empPFDetailID);

                        $("#pf-empID").val(this.empID);

                        $("#UANNo").val(this.UANNo);
                        if(!this.PFEnrollmentDate)
                        {
                          $("#PFEnrollmentDate").val();
                        }
                        else
                        {
                          $("#PFEnrollmentDate").val(formatDate(this.PFEnrollmentDate));
                        }

                        
                       //alert("null"); 
                       
                       



         /*  ------------- Family Details Start ----------------------*/         
                   
                       

                        if (fmlDtl.indexOf(this.familyDetailID)>=0 || this.familyDetailID==null)
                        {
                         
                          //do nothing
                        }
                        else
                        {
                         
                          fmlDtl.push(this.familyDetailID);

                          var r =$("#family_tbody tr").length+1;

                          var options='<?php foreach ($relationList->result() as $row) {
                              echo '<option  value='.$row->relationID.'>'.$row->relationName.'</option>';
                          }
      ?>';

                                

                      newtrFam = "<tr id="+r+" class='even pointer'><td style='width:5%;'>"+r+"</td><td style='width:20%;'><input type='hidden' name='empFamDetailID[]' value=''><input type='text' required maxlength='50' style='width:100%;' value="+this.personFullName+" name='personFullName[]' disabled> </td><td style='width:15%;'> <select name='relationID[]' id='relationID"+this.familyDetailID+"' style='height:24px;font-size:14px;width:100%;'    required disabled> <option value=''>Select</option>"+options+"</td><td style='width:35%;'> <input type='text' required maxlength='100' style='width:100%;' value="+this.address+" name='address[]' disabled> </td><td style='width:15%;'><input type='text' style='text-align:right;width:80%;'  required name='mobileNo[]' value="+this.mobileNo+" maxlength='10' disabled></td><td style='width:10%;'><button  class='btn btn-sm btn-default delete-member' name='delete-member' id="+r+" type='button' disabled title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                     $("#family_tbody").append(newtrFam);   

                     $("#relationID"+this.familyDetailID).val(this.relationID);    
                        }

          
                        
          


 /*  ------------- Education Details details Start ----------------------*/



                          if (eduDtl.indexOf(this.empEduDetailID)>=0 || this.empEduDetailID==null)
                        {
                         
                          //do nothing
                        }
                        else
                        {

                           eduDtl.push(this.empEduDetailID);
   

                        var r1 =$("#education_tbody tr").length+1;
                       
                       var options1='<?php foreach ($eduTypeList->result() as $row) {
                           echo '<option value='.$row->educationTypeID.'>'.$row->educationTypeName.'</option>';
                       }
      ?>';



                     newtrEdu = "<tr id="+r1+" class='even pointer'><td style='width:5%;'>"+r1+"</td><td style='width:25%;'><input type='hidden' name='empEduDetailID[]' value="+this.empEduDetailID+"> <select name='educationTypeID[]' id='educationTypeID"+this.empEduDetailID+"' style='height:24px;font-size:14px;width:100%;'   required disabled> <option value=''>Select</option>"+options1+"</td><td style='width:35%;'><input type='text' style='width:100%;'  required name='instituteName[]' value="+this.instituteName+" disabled  ></td><td style='width:25%;'><input type='text' style='width:100%;' value="+this.location+"  required name='location[]' disabled  ></td><td style='width:10%;'><button  class='btn btn-sm btn-default delete-member' name='delete-member' disabled id="+r+" type='button' title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                     $("#education_tbody").append(newtrEdu);

                     $("#educationTypeID"+this.empEduDetailID).val(this.educationTypeID);   

                   }


        /*  ------------- Document details Start ----------------------*/

                     
                        if (docDtl.indexOf(this.empDocDetailsID)>=0)
                        {
                          //do nothing
                        }
                        else
                        {

                           docDtl.push(this.empDocDetailsID);
                          
                           var fileType =this.docTypeName;
                           var fileName=this.docName;
                           var result=this.empDocDetailsID; 

                           var r2 =$("#document_tbody tr").length+1;

                                  newtrDoc = "<tr id="+r2+" class='even pointer'><td style='width:5%;'>"+r+"</td><td style='width:40%;'>"+fileType+"</td><td style='width:40%;'>"+fileName+"</td><td style='width:15%;'><button  class='btn btn-sm btn-default view-member' name='view-member' onclick='viewDocument(this.id)' id="+fileName+" type='button' title='View'><i class='fa fa-eye'></i></button><button  class='btn btn-sm btn-default delete-member' name='delete-member' id="+result+" type='button' title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                                $("#document_tbody").append(newtrDoc);

                              }


                       });          
                    } // ..................................... End of success
                })    // .............................. End of AJAX method 
        });


      $(document).on("click", ".delete-member", function () {    
        
                       $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Are you sure you want to delete this?</h4></center>';
                         var button=this.id;


                         document.getElementById("footer").innerHTML =  '<center><button type="button" class="btn btn-primary" data-dismiss="modal">No</button><button id='+button+' type="button" class="btn btn-primary DeleteMember">Yes</button></center>';


     });

           $(document).on("click", ".DeleteMember", function () {
            var buttonID=this.id;
           var lastDt=$("#lastWorkingDate"+buttonID).val();
           var status=$("#cntStatus"+buttonID).val();
           //alert(status);
           if(status==0)
           {
            alert('You can not delete this contract.');
            return;
           }
           else
           {
             var CntStartDt=$("#contractStartDate"+buttonID).val();
             var CntIncDt=$("#incrementDate"+buttonID).val();
             var t =CntStartDt.split("-").reverse().join("-");
             var t1 =CntIncDt.split("-").reverse().join("-");
             t =new Date(t);
             t1=new Date(t1);
             t.setFullYear(t.getFullYear() + 1);
             if(t1 <= t)
             {
                
             }
             else
             {
              alert("You Can Not Delete Active Contract. ");
              return;
             }
           

           }
            $("table tbody").find('button[name="delete-member"]').each(function(){
                        if((this.id)==buttonID){
                              if(lastDt=="" || lastDt=='NULL' || lastDt=='null' || lastDt=='01-01-1970')
                                    {
                                       $(this).parents("tr").remove();
                                    }
                                    else
                                    {
                                      alert('You Can Not Delete This Contract.');
                                    }
                             
                          }
                      });
               $('#modal').modal('hide');
            });

      $(document).on("click", "#delete_form", function () {    
        
                       $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Are you sure you want to delete this?</h4></center>';

                         document.getElementById("footer").innerHTML =  '<center><button type="button" class="btn btn-primary" data-dismiss="modal">No</button><button id="DeleteRecord" type="button" class="btn btn-primary ">Yes</button></center>';


     });


   $(document).on("click", "#DeleteRecord", function () {    

          var rowid = document.getElementById("empID").value;
          //alert(rowid);

                $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/empMasterDelete",
                    // cache: false,
                    data: "empID=" + rowid,
                    success: function(result) {
                          //alert("result "+result);
                         if (result == 1) {

                             $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"seagreen"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Record Deleted Successfully.</h4></center>';
                          var filtervalue = 0; 
                           $("#status option").filter(function() {
                               return $(this).val() == filtervalue; 
                            }).prop('selected', true);
                          document.getElementById("footer").innerHTML='';
                         /* location.reload();*/
                          FlagListChange=1;
                       }else{

                         $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">Unable To Delete.</h4></center>';
                           document.getElementById("footer").innerHTML='';
                   /*      alert('Unable To Delete Area Details');*/

                       }
                    } // ..................................... End of success
                }) 
         });



                $(document).on("click", "#addMoreContract", function () {    
                        var newtr = "";
                        var r =$("#contract_tbody tr").length+1;

                     newtr = "<tr id="+r+" class='even pointer'><td style='width:3%;'>"+r+"</td><td style='width:10%;'><input type='hidden' name='empContractDetailID[]' value=''><input type='text' required maxlength='10' style='width:100%;' name='contractDate[]' id='contractDate"+r+"' class='contractDate'> </td><td style='width:14%;'><input type='text' required maxlength='10' style='width:65%;' name='contractStartDate[]' id='contractStartDate"+r+"' onchange='setEndDate("+r+")' class='contractStartDate'>&nbsp <select id='Year"+r+"' onchange='setEndDate("+r+")' name='cntYear[]' ><option value='1' >1</option><option value='2'>2</option></select> </td><td style='width:10%;'> <input type='text' required maxlength='10' style='width:100%;' name='contractEndDate[]' onchange='setRenewalDate("+r+")' id='contractEndDate"+r+"' class='contractEndDate'></td><td style='width:10%;'> <input type='text' required maxlength='10' style='width:100%;' name='incrementDate[]'  id='incrementDate"+r+"' class='incrementDate'></td><td style='width:5%;'> <input type='checkbox'   style='width:100%;' name='isIncrement[]'  id='isIncrement"+r+"'></td><td style='width:10%;'><input type='text' required maxlength='10' style='width:100%;' class='contractRenewalDate' name='contractRenewalDate[]' id='contractRenewalDate"+r+"'></td><td style='width:32%;'><input type='text'  maxlength='10' style='width:30%;' name='lastWorkingDate[]' id='lastWorkingDate"+r+"' class='lastWorkingDate' ><input type='text'  style='width:60%;' name='remark[]' id='remark"+r+"' ><input type='hidden' name='status[]' value='1' id='cntStatus"+r+"'></td><td style='width:10%;'><button  class='btn btn-sm btn-default delete-member' name='delete-member' id="+r+" type='button'  title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                     $("#contract_tbody").append(newtr);
                     r++; 




            $( function() {
           $(".contractDate,.contractStartDate,.incrementDate,.contractEndDate,.contractRenewalDate,.dateOfJoining,.lastWorkingDate,.datepick" ).datepicker({
             changeMonth: true,
             changeYear: true,
             yearRange: "-25:+2",
             dateFormat: 'dd-mm-yy'
           });
         } );

                   });


                  $(document).on("click", "#addMoreFam", function () {    
                        var newtr = "";
                        var r =$("#family_tbody tr").length+1;

                        var options='<?php foreach ($relationList->result() as $row) {
                            echo '<option value='.$row->relationID.'>'.$row->relationName.'</option>';
                        }
      ?>';


                     newtr = "<tr id="+r+" class='even pointer'><td style='width:5%;'>"+r+"</td><td style='width:25%;'><input type='hidden' name='empFamDetailID[]' value=''><input type='text' required maxlength='50' style='width:100%;' name='personFullName[]'> </td><td style='width:20%;'> <select name='relationID[]' id='relationID' style='height:24px;font-size:14px;width:100%;'   required> <option value=''>Select</option>"+options+"</td><td style='width:25%;'>  <textarea id='address' name='address[]' rows='2' class='form-control'></textarea></td><td style='width:15%;'><input type='text' style='text-align:right;width:80%;'  required name='mobileNo[]' maxlength='10' ></td><td style='width:10%;'><button  class='btn btn-sm btn-default delete-member' name='delete-member' id="+r+" type='button' title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                     $("#family_tbody").append(newtr);
                     r++; 

                   });


                  $(document).on("click", "#addMoreEdu", function () {    
                        var newtr = "";

                        var r =$("#education_tbody tr").length+1;
                       
                       var options='<?php foreach ($eduTypeList->result() as $row) {
                           echo '<option value='.$row->educationTypeID.'>'.$row->educationTypeName.'</option>';
                       }
      ?>';



                     newtr = "<tr id="+r+" class='even pointer'><td style='width:5%;'>"+r+"</td><td style='width:25%;'><input type='hidden' name='empEduDetailID[]' value=''> <select name='educationTypeID[]' id='educationTypeID' style='height:24px;font-size:14px;width:100%;'   required> <option value=''>Select</option>"+options+"</td><td style='width:35%;'><input type='text' style='width:100%;'  required name='instituteName[]'  ></td><td style='width:25%;'><input type='text' style='width:100%;'  required name='location[]'  ></td><td style='width:10%;'><button  class='btn btn-sm btn-default delete-member' name='delete-member' id="+r+" type='button' title='Delete'><i class='fa fa-trash-o'></i></button></td></tr>";
                     $("#education_tbody").append(newtr);
                     r++; 

            $( function() {
           $( "#eduToDate,#eduFromDate,.datepick" ).datepicker({
             changeMonth: true,
             changeYear: true,
             yearRange: "-25:+0",
             dateFormat: 'dd-mm-yy'
           });
         } );

        });



$(document).on("click", "#close_form1", function () {  
$('form').each(function() { this.reset() });


$("#content_form, #print_btn").hide();
$("#content_table").show();
var empFilterStatus= $("#empFilterStatus").val();
//alert(empFilterStatus);
/*  $("div.alert").hide();*/
if(FlagListChange!=0)
{
$('#modal5').modal('show');
$("#datatable > tbody").html("");
var table = $('#datatable').DataTable();
table.clear();
table.draw();

$.ajax ({
type: "POST",
data:{empFilterStatus:empFilterStatus},
url: "<?= base_url(); ?>index.php/empMasterView",
success: function(result) {

  $('#modal5').modal('hide');

var i=0;
var buttons='';
var obj=  $.parseJSON(result);

$.each(obj[1], function() {   

var empID=this.empID;
$.each(obj[2], function() {  

if(this.buttonIDName=='' && this.formName=='empmasterform')
{

buttons+=  '<button id='+empID+' type="button"  class="btn btn-default btn-xs view_record" >'+this.formButtonName+'</button>';

} 

});  

var st=this.status;
var status='';
if (st==1) 
{
status="Active";
}
else
{
status="Inactive";
}

//var empName=''+this.empFirstName.toUpperCase()+' '+this.empFatherName.toUpperCase()+' '+this.empLastName.toUpperCase()+'';
var empName=this.empName.toUpperCase();

table.row.add( {
"0":    i+1,
"1":   this.empCode,
"2":   empName,
"3":   this.departmentName,
"4":   this.designationName,
"5":   this.joiningDate,
"6":   status,
"7":   buttons,

} ).draw();

buttons='';
i++;
});                      
} 
}) 
}

});


    </script>
      <script src="<?= base_url(); ?>build/js/myjs.js"></script>
       <script>
         $( function() {
           $( ".contractStartDate,#dateOfMarriage,.datepick" ).datepicker({
             changeMonth: true,
             changeYear: true,
             yearRange: "-55:+0",
             dateFormat: 'dd-mm-yy'
           });
         } );


            $( function() {
           $( "#dateOfBirth,.datepick" ).datepicker({
             changeMonth: true,
             changeYear: true,
             maxDate: "-18Y",
             yearRange: "-70:+0",
             dateFormat: 'dd-mm-yy'
           });
         } );


           $( function() {
           $( "#PFEnrollmentDate,#joiningDate,.datepick" ).datepicker({
             changeMonth: true,
             changeYear: true,
             maxDate: "0",
             yearRange: "-55:+0",
             dateFormat: 'dd-mm-yy'
           });
         } );


           

             $( function() {
           $( ".contractEndDate,.contractRenewalDate,.datepick" ).datepicker({
             changeMonth: true,
             changeYear: true,
             yearRange: "-0:+01",
             dateFormat: 'dd-mm-yy'
           });
         } );

           

    $(document).on("click", "#add_form", function () 
    { 
      var newtr="";
      $('form').each(function() { this.reset() });
      $("#education_tbody").innerHTML="";
       $("#specificationTable > tbody").html("");
     

      $("#empCode").prop('disabled', true);
      $("#empID").attr('readonly', true);
      $('ul li.active').removeClass('active');
      $('li#personalTab').addClass("active");
      $('Div [role="tabpanel"]').removeClass("active in");
      $('#tab_content-personal').addClass("active in");
     });

    $(document).on("click", "#edit_form", function () { 
      $("#empCode").prop('disabled', true);
    });

    function viewDocument(docName)
    {
                
      $('#modal1').modal('show');
      $("#viewDoc").attr("src","../EmpDoc/"+docName);

    }

    function setEndDate(a)
    {
        var CntStartDt=document.getElementById('contractStartDate'+a).value;

        var CntStartDt1 = CntStartDt.split(/\-/).reverse().join('/');
        var bondyr=parseInt(document.getElementById('Year'+a).value);
        var d = new Date(CntStartDt1);
      
        var year = d.getFullYear();
        var month = d.getMonth();
        var day = d.getDate();
        var c = new Date(year + bondyr, month, day-1);
        var c1 = new Date(year + bondyr, month, day);
        var cd = new Date(year + 1, month, day);
     
        var cntEndDt=formatDate1(c);
        var cntRenewalDt=formatDate1(c1);
        var IncDt=formatDate1(cd);
       
        document.getElementById('contractEndDate'+a).value=cntEndDt;
        document.getElementById('contractRenewalDate'+a).value=cntRenewalDt;
        document.getElementById('incrementDate'+a).value=IncDt;
        

    }


    function setRenewalDate(a)
    {
        var CntEndDt=document.getElementById('contractEndDate'+a).value;
        document.getElementById('contractRenewalDate'+a).value=CntEndDt;
    }
      </script>

      <script type="text/javascript">
       
  
        $('#getCenterAddr').click(function(){
            if($(this).prop("checked") == true){
              
                var empID=document.getElementById("contact-empID").value;

                  $.ajax ({
                    type: "POST",
                    url: "<?= base_url(); ?>index.php/getCenterAddress",
                    // cache: false,
                    data: "empID=" + empID,
                    success: function(newresultdata) {

                    
                             $.each($.parseJSON(newresultdata), function() {

                              document.getElementById('currentAddress').value=this.centerAddr;
                              document.getElementById('currentPincode').value=this.centerPincode;


                             })

                         } , error:function(result) {
                        
                          $('#modal').modal('show');
                         $("#modelContent").removeAttr("style");
                          $("#modelContent").css({"background":"crimson"});
                         document.getElementById("modalBody").innerHTML = '<center><h4 style="color:black;">DataBase Error Occured.</h4></center>';
                           document.getElementById("footer").innerHTML='';

                    }
              });



            }
            else if($(this).prop("checked") == false){
              
                document.getElementById("currentAddress").value="";
                document.getElementById("currentPincode").value="";
            }
        });


            $('#copyCurrentAddr').click(function(){
            if($(this).prop("checked") == true){
            
                var currntAddr=document.getElementById("currentAddress").value;
               
                var currntPin= document.getElementById("currentPincode").value;
                 document.getElementById("permanentAddress").value=""+currntAddr;
                 document.getElementById("permanentPincode").value=""+currntPin;

            }
            else if($(this).prop("checked") == false){
               
                document.getElementById("permanentAddress").value="";
                document.getElementById("permanentPincode").value="";
            }
        });
  

      </script>
    }

   
  </body>
</html>