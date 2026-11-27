<?php

class EmployeeMasterModel extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Calcutta');
    }

    public function EmpMasterAdd($empFirstName, $empLastName, $empFatherName, $empMotherName, $gender, $marritalStatus, $dateOfBirth, $dateOfMarriage, $spouseName, $bloodGroup, $qualification, $drivingLicenseNo, $adharNo, $panNo, $residentType, $status, $storeduserid)
    {

        $this->db->trans_begin(true);

        $result = $this->db->query('SELECT max(empID)empID FROM emp_master');

        if (! $result) {
            echo 'Could not run query: '.mysql_error();
            exit;
        }

        if ($result->num_rows() > 0) {
            foreach ($result->result() as $task) {
                $lastID = $task->empID;
            }
        } else {
            $lastID = 0;
        }

        $lastID = $lastID + 1;
        $defaultNo = sprintf('%06d', $lastID);

        $empCodeStartChar = 'CI';
        $empCode = $empCodeStartChar.$defaultNo;

        $sql = "insert into emp_master (empCode,empFirstName,empLastName,empFatherName,empMotherName,gender,marritalStatus,dateOfBirth,dateOfMarriage,spouseName,bloodGroup,qualification,drivingLicenseNo,adharNo,panNo,residentType,status,createdUser,createdDateTime)
					values ('".$empCode."','".$empFirstName."','".$empLastName."','".$empFatherName."','".$empMotherName."','".$gender."','".$marritalStatus."','".$dateOfBirth."','".$dateOfMarriage."','".$spouseName."','".$bloodGroup."','".$qualification."','".$drivingLicenseNo."','".$adharNo."','".$panNo."','".$residentType."','".$status."','".$storeduserid."','".date('Y-m-d H:i:s')."')";

        $this->db->query($sql);
        $empID = $this->db->insert_id();
        $sql1 = 'call  sp_updateaccountmaster';
        $this->db->query($sql1);

        // echo $empCode;
        // echo $this->db->insert_id();

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();

            return 0;
        } else {
            $this->db->trans_commit();
            echo $empCode;
            echo $empID;
        }

        $this->db->trans_complete();

    }

    public function EmpWorkDetailsAdd($empID, $centerID, $companyMasterID, $gradeID, $departmentID, $designationID, $joiningDate, $contract_data, $storeduserid)
    {

        $this->db->trans_begin(true);

        $sql = 'insert into emp_work_details (empID,centerID,companyMasterID,gradeID,departmentID,designationID,joiningDate,createdUser,createdDateTime) values ('.$empID.",'".$centerID."','".$companyMasterID."','".$gradeID."','".$departmentID."','".$designationID."','".$joiningDate."','".$storeduserid."','".date('Y-m-d H:i:s')."')";

        $this->db->query($sql);

        $lastempWorkDetailID = $this->db->insert_id();

        //  	insert details into employee salary master

        $sql2 = 'insert into  emp_salary_master (empID,gradeID,basicSalAmt,DA,CONV,PF,PT,LWF,totalSalAmt) 
		SELECT '.$empID.",gradeID, basicSalAmt, DA, CONV,PF,PT,0,totalSalAmt
		FROM salary_master where gradeID='".$gradeID."' and status=1";

        $sql3 = "update account_master set AccountCenterID='".$centerID."' where mastergrp='E' and masterid='".$empID."'";

        $this->db->query($sql2);

        if (empty($contract_data)) {
            return $lastempWorkDetailID;
        } else {

            $combined_result = [];
            $dateTime = date('Y-m-d H:i:s');
            $id = $empID;
            for ($i = 0; $i < count($contract_data); $i++) {
                $combined_result[$i] = ['empID' => $id, 'contractDate' => date('Y-m-d', strtotime($contract_data[$i]['contractDate'])), 'contractType' => $contract_data[$i]['contractType'], 'contractStartDate' => date('Y-m-d', strtotime($contract_data[$i]['contractStartDate'])), 'contractEndDate' => date('Y-m-d', strtotime($contract_data[$i]['contractEndDate'])),  'contractRenewalDate' => date('Y-m-d', strtotime($contract_data[$i]['contractRenewalDate'])), 'incrementDate' => date('Y-m-d', strtotime($contract_data[$i]['incrementDate'])), 'isIncrement' => $contract_data[$i]['isIncrement'], 'remark' => $contract_data[$i]['remark'], 'status' => $contract_data[$i]['status'], 'allowCL' => $contract_data[$i]['allowCL'], 'createdUser' => $storeduserid, 'createdDateTime' => $dateTime];
            }
            $this->db->insert_batch('emp_contract_details', $combined_result);

        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();

            return 0;
        } else {
            $this->db->query($sql3);
            $this->db->trans_commit();

            return $lastempWorkDetailID;
        }

        $this->db->trans_complete();

    }

    public function EmpWorkDetailsUpdate($empWorkDetailID, $empID, $centerID, $companyMasterID, $gradeID, $departmentID, $designationID, $joiningDate, $contract_data, $storeduserid)
    {

        $this->db->trans_begin(true);
        $sql = " Update emp_work_details SET centerID='".$centerID."',companyMasterID='".$companyMasterID."',gradeID='".$gradeID."',departmentID='".$departmentID."',designationID='".$designationID."',joiningDate='".$joiningDate."',modifiedUser='".$storeduserid."',modifiedDateTime='".date('Y-m-d H:i:s')."' WHERE empWorkDetailID = '".$empWorkDetailID."'";

        $sql1 = "select 1 from emp_salary_master where empID='".$empID."'";
        $sql2 = 'insert into  emp_salary_master (empID,gradeID,basicSalAmt,DA,CONV,PF,PT,LWF,totalSalAmt) 
		SELECT '.$empID.",gradeID, basicSalAmt, DA, CONV,PF,PT,0,totalSalAmt
		FROM salary_master where gradeID='".$gradeID."' and status=1";

        $sql3 = " Update emp_salary_master a inner join salary_master b on a.gradeID=b.gradeID SET a.gradeID='".$gradeID."',a.modifiedUser='".$storeduserid."',a.modifiedDateTime='".date('Y-m-d H:i:s')."' WHERE a.empID = '".$empID."'";

        $sql4 = "update account_master set AccountCenterID='".$centerID."' where mastergrp='E' and masterid='".$empID."'";

        $this->db->query($sql);
        $result = $this->db->query($sql1);

        if ($result->num_rows() > 0) {
            foreach ($result->result() as $task) {
                $this->db->query($sql3);
            }
        } else {
            $this->db->query($sql2);
        }

        // $this->db-> query($sql1);

        if (empty($contract_data)) {
            return true;
        } else {

            $combined_result = [];
            $del_ids = [];
            $dateTime = date('Y-m-d H:i:s');
            $id = $empID;
            for ($i = 0; $i < count($contract_data); $i++) {

                $del_ids[$i] = $contract_data[$i]['empContractDetailID'];
                $combined_result[$i] = [
                    'empContractDetailID' => $contract_data[$i]['empContractDetailID'],
                    'empID' => $id,
                    'contractDate' => date('Y-m-d', strtotime($contract_data[$i]['contractDate'])),
                    'contractType' => $contract_data[$i]['contractType'],
                    'contractStartDate' => date('Y-m-d', strtotime($contract_data[$i]['contractStartDate'])),
                    'contractEndDate' => date('Y-m-d', strtotime($contract_data[$i]['contractEndDate'])),
                    'contractRenewalDate' => date('Y-m-d', strtotime($contract_data[$i]['contractRenewalDate'])),
                    'incrementDate' => date('Y-m-d', strtotime($contract_data[$i]['incrementDate'])),
                    'isIncrement' => $contract_data[$i]['isIncrement'],
                    'remark' => $contract_data[$i]['remark'],
                    'status' => $contract_data[$i]['status'],
                    'allowCL' => $contract_data[$i]['allowCL'],
                    'createdUser' => $storeduserid,
                    'createdDateTime' => $dateTime,
                    'modifiedUser' => $storeduserid,
                    'modifiedDateTime' => $dateTime,
                    'lastWorkingDate' => date('Y-m-d', strtotime($contract_data[$i]['lastWorkingDate']))];
            }

            $this->db->where('empID', $empID);
            $this->db->where('status', 1);
            $this->db->where_not_in('empContractDetailID', $del_ids);
            $this->db->delete('emp_contract_details');

            $this->db->insert_on_duplicate_update_batch('emp_contract_details', $combined_result);

        }

        if ($this->db->trans_status() === false) {
            $this->db->query($sql4);
            $this->db->trans_rollback();

            return false;
        } else {
            $this->db->query($sql4);
            $this->db->trans_commit();

            return 'Updated';
        }

        $this->db->trans_complete();

        /*	   if ($this->db->affected_rows() > 0) {




                    if (empty($contract_data)) {
                        return true;
                    }
                    else{
                            $combined_result =[];
                            $dateTime=date('Y-m-d H:i:s');
                                   $id=$empID;
                                for($i=0;$i<sizeof($contract_data);$i++)
                                  {
                                $combined_result[$i] = array (
                                    'empContractDetailID' => $contract_data[$i]['empContractDetailID'],
                                    'empID' => $id,
                                    'contractDate' => date("Y-m-d", strtotime($contract_data[$i]['contractDate'])) ,
                                    'contractType' =>  $contract_data[$i]['contractType'],
                                    'contractStartDate' => date("Y-m-d", strtotime($contract_data[$i]['contractStartDate'])),
                                    'contractEndDate' =>  date("Y-m-d", strtotime($contract_data[$i]['contractEndDate'])),
                                    'contractRenewalDate'=>date("Y-m-d",strtotime($contract_data[$i]['contractRenewalDate'])),
                                    'incrementDate'=>date("Y-m-d",strtotime($contract_data[$i]['incrementDate'])),
                                    'isIncrement' => $contract_data[$i]['isIncrement'],
                                    'remark' => $contract_data[$i]['remark'],
                                    'status' =>$contract_data[$i]['status'],
                                    'modifiedUser' => $storeduserid,
                                    'modifiedDateTime' => $dateTime);
                                  }

                                //$this->db->update_batch('emp_contract_details',$combined_result,'empContractDetailID');
                                $this->db->insert_on_duplicate_update_batch('emp_contract_details',$combined_result);
                                return 'Updated';
                                //return $combined_result;

                            }


                }else{
                    return false;
                }*/

    }

    public function EmpFamilyDetailsAdd($empID, $family_data, $storeduserid)
    {

        /*$sql="delete from emp_family_details where empID='".$empID."'";
        $this->db-> query($sql);*/

        if (empty($family_data)) {
            return true;
        } else {
            $combined_result = [];
            $dateTime = date('Y-m-d H:i:s');
            for ($i = 0; $i < count($family_data); $i++) {
                $combined_result[$i] = ['empID' => $empID, 'personFullName' => $family_data[$i]['personFullName'], 'relationID' => $family_data[$i]['relationID'], 'address' => $family_data[$i]['address'], 'mobileNo' => $family_data[$i]['mobileNo'], 'createdUser' => $storeduserid, 'createdDateTime' => $dateTime];
            }
            $this->db->insert_on_duplicate_update_batch('emp_family_details', $combined_result);

            return true;
        }
    }

    public function GetCenterAddress($empID)
    {
        $sql = "select centerID from emp_work_details where empID='".$empID."'";

        $q = $this->db->query($sql);

        if ($q->num_rows() > 0) {
            foreach ($q->result() as $task) {
                $data[] = $task;
            }

        }

        $asd = $data['0'];

        $centerID = $asd->centerID;

        $sql1 = "select centerAddr,centerPincode from center_master where centerID='".$centerID."'";

        $q2 = $this->db->query($sql1);
        if ($q2->num_rows() > 0) {
            foreach ($q2->result() as $task) {
                $data1[] = $task;
            }

            return $data1;
        }

    }

    public function EmpContactDetailsAdd($empID, $mobNo1, $mobNo2, $residenceNo1, $emailID1, $stateID, $city, $currentAddress, $permanentAddress, $currentPincode, $permanentPincode, $storeduserid)
    {
        $sql = "insert into emp_contact_details (empID,mobNo1,mobNo2,residenceNo1,emailID1,stateID,city,currentAddress,permanentAddress,currentPincode,permanentPincode,createdUser,createdDateTime) values ('".$empID."','".$mobNo1."','".$mobNo2."','".$residenceNo1."','".$emailID1."','".$stateID."','".$city."','".$currentAddress."','".$permanentAddress."','".$currentPincode."','".$permanentPincode."','".$storeduserid."','".date('Y-m-d H:i:s')."')";

        try {
            $this->db->query($sql);
        } catch (Exception $e) {
            $this->db->_error_message();
            $this->db->_error_number();

            return false;
        }

        if ($this->db->affected_rows() > 0) {
            $lastEmpContactDetailID = $this->db->insert_id();

            return $lastEmpContactDetailID;
        } else {
            return false;
        }

    }

    public function EmpContactDetailsUpdate($empContactDetailID, $mobNo1, $mobNo2, $residenceNo1, $emailID1, $stateID, $city, $currentAddress, $permanentAddress, $currentPincode, $permanentPincode, $storeduserid)
    {
        $sql = " Update emp_contact_details SET mobNo1='".$mobNo1."',mobNo2='".$mobNo2."',residenceNo1='".$residenceNo1."',emailID1='".$emailID1."',stateID='".$stateID."',city='".$city."',currentAddress='".$currentAddress."',permanentAddress='".$permanentAddress."',currentPincode='".$currentPincode."',permanentPincode='".$permanentPincode."',modifiedUser='".$storeduserid."',modifiedDateTime='".date('Y-m-d H:i:s')."' WHERE empContactDetailID = '".$empContactDetailID."'";

        $this->db->query($sql);
        if ($this->db->affected_rows() > 0) {
            return 'Updated';
        } else {
            return false;
        }

    }

    public function EmpBankDetailsAdd($empID, $bankName, $bankBranch, $IFSCCode, $bankAccNo, $storeduserid)
    {
        $sql = "insert into emp_bank_details (empID,bankName,bankBranch,IFSCCode,bankAccNo,createdUser,createdDateTime) values ('".$empID."','".$bankName."','".$bankBranch."','".$IFSCCode."','".$bankAccNo."','".$storeduserid."','".date('Y-m-d H:i:s')."')";

        try {
            $this->db->query($sql);
        } catch (Exception $e) {
            $this->db->_error_message();
            $this->db->_error_number();

            return false;
        }

        if ($this->db->affected_rows() > 0) {
            $lastEmpBankDetailID = $this->db->insert_id();

            return $lastEmpBankDetailID;
        } else {
            return false;
        }

    }

    public function EmpBankDetailsUpdate($empBankDetailID, $bankName, $bankBranch, $IFSCCode, $bankAccNo, $storeduserid)
    {
        $sql = " Update emp_bank_details SET bankName='".$bankName."',bankBranch='".$bankBranch."',IFSCCode='".$IFSCCode."',bankAccNo='".$bankAccNo."',modifiedUser='".$storeduserid."',modifiedDateTime='".date('Y-m-d H:i:s')."' WHERE empBankDetailID = '".$empBankDetailID."'";

        $this->db->query($sql);
        if ($this->db->affected_rows() > 0) {
            return 'Updated';
        } else {
            return false;
        }

    }

    public function EmpPFDetailsAdd($empID, $UANNo, $PFEnrollmentDate, $storeduserid)
    {
        $sql = "insert into emp_pf_details (empID,UANNo,PFEnrollmentDate,createdUser,createdDateTime) values ('".$empID."','".$UANNo."','".$PFEnrollmentDate."','".$storeduserid."','".date('Y-m-d H:i:s')."')";

        try {
            $this->db->query($sql);
        } catch (Exception $e) {
            $this->db->_error_message();
            $this->db->_error_number();

            return false;
        }

        if ($this->db->affected_rows() > 0) {
            $lastEmpPFDetailID = $this->db->insert_id();

            return $lastEmpPFDetailID;
        } else {
            return false;
        }

    }

    public function EmpPFDetailsUpdate($empPFDetailID, $UANNo, $PFEnrollmentDate, $storeduserid)
    {
        $sql = " Update emp_pf_details SET UANNo='".$UANNo."',PFEnrollmentDate='".$PFEnrollmentDate."',modifiedUser='".$storeduserid."',modifiedDateTime='".date('Y-m-d H:i:s')."' WHERE empPFDetailID = '".$empPFDetailID."'";

        $this->db->query($sql);
        if ($this->db->affected_rows() > 0) {
            return 'Updated';
        } else {
            return false;
        }

    }

    public function EmpEducationDetailsAdd($empID, $education_data, $storeduserid)
    {

        $sql = "delete from emp_education_details where empID='".$empID."'";
        $this->db->query($sql);

        if (empty($education_data)) {
            return true;
        } else {

            $combined_result = [];
            $dateTime = date('Y-m-d H:i:s');
            for ($i = 0; $i < count($education_data); $i++) {
                $combined_result[$i] = ['empID' => $empID, 'educationTypeID' => $education_data[$i]['educationTypeID'], 'instituteName' => $education_data[$i]['instituteName'], 'location' => $education_data[$i]['location'], 'createdUser' => $storeduserid, 'createdDateTime' => $dateTime];
            }
            $this->db->insert_batch('emp_education_details', $combined_result);

            return true;
        }
    }

    public function EmpDocumentsDetailsAdd($empID, $docTypeID, $imgname, $storeduserid)
    {

        $docName = $imgname;

        $sql = "insert into emp_doc_details (empID,docTypeID,docName,status,createdUser,createdDateTime) values ('".$empID."','".$docTypeID."','".$docName."','1','".$storeduserid."','".date('Y-m-d H:i:s')."')";

        try {
            $this->db->query($sql);
        } catch (Exception $e) {
            $this->db->_error_message();
            $this->db->_error_number();

            return false;
        }

        if ($this->db->affected_rows() > 0) {
            $lastEmpDocDetailsID = $this->db->insert_id();

            return $lastEmpDocDetailsID;
        } else {
            return 0;
        }

    }

    public function getEducationTypeList()
    {
        $sql = 'select * from educationtype_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getCenterList()
    {

        $sql = 'select * from center_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getCompanyList()
    {

        $sql = 'select * from company_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getGradeList()
    {

        $sql = 'select * from grade_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getDepartmentList()
    {
        $sql = 'select * from department_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getDesignationList()
    {
        $sql = 'select * from designation_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getStateList()
    {
        $sql = 'select * from state_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getRelationList()
    {
        $sql = 'select * from relation_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getEduTypeList()
    {
        $sql = 'select * from educationtype_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getDocTypeList()
    {
        $sql = 'select * from doctype_master';
        $query = $this->db->query($sql);

        return $query;
    }

    public function getCenterListView()
    {
        $this->db->select('*');
        $this->db->from('center_master');
        $q = $this->db->get();
        if ($q->num_rows() > 0) {
            foreach ($q->result() as $task) {
                $data[] = $task;
            }

            return $data;
        }
    }

    public function getDepartmentListView()
    {
        $this->db->select('*');
        $this->db->from('department_master');
        $q = $this->db->get();
        if ($q->num_rows() > 0) {
            foreach ($q->result() as $task) {
                $data[] = $task;
            }

            return $data;
        }
    }

    public function getDesignationListView()
    {
        $this->db->select('*');
        $this->db->from('designation_master');
        $q = $this->db->get();
        if ($q->num_rows() > 0) {
            foreach ($q->result() as $task) {
                $data[] = $task;
            }

            return $data;
        }
    }

    public function getGradeListView()
    {
        $this->db->select('*');
        $this->db->from('grade_master');
        $q = $this->db->get();
        if ($q->num_rows() > 0) {
            foreach ($q->result() as $task) {
                $data[] = $task;
            }

            return $data;
        }
    }

    public function FetchEmpDetails($empid)
    {
        $sql = "select *,a.status,f.status as cntstatus from emp_master a left join emp_work_details ew on ew.empID=a.empID left join emp_family_details b on b.empID=a.empID left join emp_contact_details c on c.empID=a.empID left join emp_doc_details d on d.empID=a.empID left join emp_education_details e on e.empID=a.empID left join emp_contract_details f on f.empID=a.empID left join emp_bank_details g on g.empID=a.empID left join emp_pf_details h on h.empID=a.empID where a.empID='".$empid."'";
        $q = $this->db->query($sql);

        if ($q->num_rows() > 0) {
            foreach ($q->result() as $task) {
                $data[] = $task;
            }

            return $data;
        }
    }

    public function EmployeeMasterView()
    {

        $sql = "
select a.empID,a.empCode,upper(concat(a.empfirstName,' ',a.empfathername,' ',a.emplastname)) as empName,b.departmentName,c.designationName,ew.joiningDate,a.status,a.agencyemp
from emp_master a 
left join emp_work_details ew on ew.empID=a.empID 
left join department_master b on ew.departmentID=b.departmentID 
left join designation_master c on ew.designationID=c.designationID  
where a.status=1
order by a.empID DESC";
        $query = $this->db->query($sql);

        return $query;
    }

    public function empMasterView1($empFilterStatus)
    {

        $filterContion = '';
        if ($empFilterStatus == 1) {
            $filterContion = 'where a.status=1 ';
        }
        if ($empFilterStatus == 0) {
            $filterContion = 'where a.status=0';
        }

        $sql = "select a.empID,a.empCode,upper(concat(a.empfirstName,' ',a.empfathername,' ',a.emplastname)) as empName, 		b.departmentName,c.designationName,ew.joiningDate,a.status,a.agencyemp
		from emp_master a 
		left join emp_work_details ew on ew.empID=a.empID 
		left join department_master b on ew.departmentID=b.departmentID 
		left join designation_master c on ew.designationID=c.designationID  
		".$filterContion.'
		order by a.empID DESC';

        $q = $this->db->query($sql);
        if ($q->num_rows() > 0) {
            foreach ($q->result() as $task) {
                $data[] = $task;
            }

            return $data;
        }
    }

    public function EmpMasterUpdate($empID, $empFirstName, $empLastName, $empFatherName, $empMotherName, $gender, $marritalStatus, $dateOfBirth, $dateOfMarriage, $spouseName, $bloodGroup, $qualification, $drivingLicenseNo, $adharCardNo, $panNo, $residentType, $status, $storeduserid)
    {

        $sql = " Update emp_master SET empFirstName='".$empFirstName."',empLastName='".$empLastName."',empFatherName='".$empFatherName."',empMotherName='".$empMotherName."',gender='".$gender."',marritalStatus='".$marritalStatus."',dateOfBirth='".$dateOfBirth."',dateOfMarriage='".$dateOfMarriage."',spouseName='".$spouseName."',bloodGroup='".$bloodGroup."',qualification='".$qualification."',drivingLicenseNo='".$drivingLicenseNo."',adharNo='".$adharCardNo."',panNo='".$panNo."',residentType='".$residentType."',status='".$status."',modifiedUser='".$storeduserid."',modifiedDateTime='".date('Y-m-d H:i:s')."' WHERE empID =  '".$empID."'";

        $this->db->query($sql);
        if ($this->db->affected_rows() > 0) {
            return 'Updated';
        } else {
            return false;
        }
    }

    public function EmpDocDelete($empDocDetailsID)
    {
        $sql = "Update emp_doc_details SET status='0' WHERE empDocDetailsID =  '".$empDocDetailsID."'";
        $this->db->query($sql);
        if ($this->db->affected_rows() > 0) {
            return 1;
        } else {
            return false;
        }
    }

    public function EmpMasterDelete($empID)
    {
        $sql = "Update emp_master SET status='0' WHERE empID =  '".$empID."'";
        $this->db->query($sql);
        if ($this->db->affected_rows() > 0) {
            return 1;
        } else {
            return false;
        }
    }
}
