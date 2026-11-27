<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class EmployeeMaster extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('EmployeeMasterModel');
        $this->load->library(['form_validation', 'session', 'common']);
        $this->load->helper(['url', 'html', 'form']);
    }

    public function EmpMasterForm()
    {
        $data['resultdata'] = $this->EmployeeMasterModel->EmployeeMasterView();
        $data['educationTypeList'] = $this->EmployeeMasterModel->getEducationTypeList();
        $data['centerList'] = $this->EmployeeMasterModel->getCenterList();
        $data['companyList'] = $this->EmployeeMasterModel->getCompanyList();
        $data['gradeList'] = $this->EmployeeMasterModel->getGradeList();
        $data['departmentList'] = $this->EmployeeMasterModel->getDepartmentList();
        $data['designationList'] = $this->EmployeeMasterModel->getDesignationList();
        $data['relationList'] = $this->EmployeeMasterModel->getRelationList();
        $data['eduTypeList'] = $this->EmployeeMasterModel->getEduTypeList();
        $data['docTypeList'] = $this->EmployeeMasterModel->getDocTypeList();
        $data['stateList'] = $this->EmployeeMasterModel->getStateList();
        $data['companydtl'] = $this->common->companyDetails($_SESSION['USER_ID']);

        if (isset($_SESSION['USER_NAME'])) {
            $data['userLeftMenuList'] = $this->common->userLeftMenuList($_SESSION['USER_ID']);

            $this->load->view('empMasterform', $data);
        } else {
            redirect('/login');
            exit();
        }
    }

    public function EmpMasterView()
    {

        $empFilterStatus = $this->input->post('empFilterStatus');
        $data['1'] = $this->EmployeeMasterModel->EmpMasterView1($empFilterStatus);
        $data['2'] = $this->common->userLeftMenuList($_SESSION['USER_ID']);
        echo json_encode($data);
    }

    public function EmpMasterAdd()
    {

        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }

        $empID = $this->input->post('empID');
        $empFirstName = $this->input->post('empFirstName');
        $empLastName = $this->input->post('empLastName');
        $empFatherName = $this->input->post('empFatherName');
        $empMotherName = $this->input->post('empMotherName');
        $gender = $this->input->post('gender');
        $marritalStatus = $this->input->post('marritalStatus');
        $dateOfBirth1 = $this->input->post('dateOfBirth');
        $dateOfBirth = date('Y-m-d', strtotime($dateOfBirth1));
        $dateOfMarriage1 = $this->input->post('dateOfMarriage');
        if (empty($dateOfMarriage1)) {
            $dateOfMarriage = 'NULL';
            $res = 1;
        } else {
            $dateOfMarriage = date('Y-m-d', strtotime($dateOfMarriage1));
            $res = 2;
        }

        $spouseName = $this->input->post('spouseName');
        $bloodGroup = $this->input->post('bloodGroup');
        $qualification = $this->input->post('qualification');
        $drivingLicenseNo = $this->input->post('drivingLicenseNo');
        $adharCardNo = $this->input->post('adharNo');
        $panNo = $this->input->post('panNo');
        $residentType = $this->input->post('residentType');
        $status = $this->input->post('status');

        if (empty($empID)) {
            $query = $this->EmployeeMasterModel->EmpMasterAdd($empFirstName, $empLastName, $empFatherName, $empMotherName, $gender, $marritalStatus, $dateOfBirth, $dateOfMarriage, $spouseName, $bloodGroup, $qualification, $drivingLicenseNo, $adharCardNo, $panNo, $residentType, $status, $storeduserid);
            echo $query;
        } else {

            $query = $this->EmployeeMasterModel->EmpMasterUpdate($empID, $empFirstName, $empLastName, $empFatherName, $empMotherName, $gender, $marritalStatus, $dateOfBirth, $dateOfMarriage, $spouseName, $bloodGroup, $qualification, $drivingLicenseNo, $adharCardNo, $panNo, $residentType, $status, $storeduserid);
            echo $query;
        }
    }

    public function EmpWorkDetailsAdd()
    {
        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }
        $empID = $this->input->post('empID');
        $empWorkDetailID = $this->input->post('empWorkDetailID');

        $centerID = $this->input->post('centerID');
        $companyMasterID = $this->input->post('companyMasterID');
        $gradeID = $this->input->post('gradeID');
        $departmentID = $this->input->post('departmentID');
        $designationID = $this->input->post('designationID');
        $allowCL = $this->input->post('allowCL');
        /*    if(isset($_POST['joiningDate']))
            {
              $joiningDate ='0000-00-00';


            }
            else
            {
                $joiningDate1=$this->input->post('joiningDate');
            $joiningDate = date("Y-m-d", strtotime($joiningDate1));
            }*/

        $joiningDate1 = $this->input->post('joiningDate');
        $joiningDate = date('Y-m-d', strtotime($joiningDate1));

        $empContractDetailID = $this->input->post('empContractDetailID');
        /* $probationPeriod=$this->input->post('probationPeriod');
         $monthYear=$this->input->post('monthYear');*/
        $incrementDate = $this->input->post('incrementDate');
        if (isset($_POST['isIncrement'])) {
            $isIncrement = 1;
        } else {
            $isIncrement = 0;
        }

        $contractDate = $this->input->post('contractDate');
        $contractStartDate = $this->input->post('contractStartDate');
        $contractEndDate = $this->input->post('contractEndDate');
        $contractRenewalDate = $this->input->post('contractRenewalDate');
        $remark = $this->input->post('remark');
        $currentDate = date('d-m-Y');

        $status = $this->input->post('status');
        $isIncrement = $this->input->post('isIncrement');
        $contractType = $this->input->post('cntYear');
        $lastWorkingDate = $this->input->post('lastWorkingDate');
        // $lastWorkingDate = date("Y-m-d", strtotime($lastWorkingDate1));

        $contract_data = [];
        for ($i = 0; $i < count($contractDate); $i++) {

            /*

              if($joiningDate1-$contractDate[$i]==0)
              {
                $contractType=1;   //new emp
              }
              else
              {
                $contractType=2;   //old emp
              }*/

            // $status=$this->input->post('status');

            if ($i == (count($contractDate) - 1)) {
                $status = 1;
            } else {
                $status = 0;
            }

            /*          if($i==(sizeof($contractDate)-1))
                       {

                      if($currentDate-$contractRenewalDate[$i]==0)
                      {
                          $status=0;
                      }
                      else
                      {
                        $status=1;
                      }

                    }*/
            /*     else
                 {
                   $status=0;
                 }*/

            if (isset($_POST['isIncrement'][$i])) {
                $isIncrement = 1;
            } else {
                $isIncrement = 0;
            }

            $contract_data[$i] = ['empContractDetailID' => $empContractDetailID[$i], 'contractDate' => $contractDate[$i], 'contractType' => $contractType[$i], 'contractStartDate' => $contractStartDate[$i], 'contractEndDate' => $contractEndDate[$i], 'contractRenewalDate' => $contractRenewalDate[$i], 'remark' => $remark[$i], 'incrementDate' => $incrementDate[$i], 'isIncrement' => $isIncrement, 'status' => $status, 'allowCL' => $allowCL, 'lastWorkingDate' => $lastWorkingDate[$i]];
        }

        if (empty($empWorkDetailID)) {
            $query = $this->EmployeeMasterModel->EmpWorkDetailsAdd($empID, $centerID, $companyMasterID, $gradeID, $departmentID, $designationID, $joiningDate, $contract_data, $storeduserid);
            echo $query;
        } else {

            $query = $this->EmployeeMasterModel->EmpWorkDetailsUpdate($empWorkDetailID, $empID, $centerID, $companyMasterID, $gradeID, $departmentID, $designationID, $joiningDate, $contract_data, $storeduserid);
            echo $query;
            // print_r($query) ;
        }

    }

    public function EmpFamilyDetailsAdd()
    {
        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }
        $empID = $this->input->post('empID');
        $personFullName = $this->input->post('personFullName');
        $relationID = $this->input->post('relationID');
        $address = $this->input->post('address');
        $mobileNo = $this->input->post('mobileNo');
        $family_data = [];
        for ($i = 0; $i < count($personFullName); $i++) {
            $family_data[$i] = ['personFullName' => $personFullName[$i], 'relationID' => $relationID[$i], 'address' => $address[$i], 'mobileNo' => $mobileNo[$i]];
        }

        if ($empID) {
            $query = $this->EmployeeMasterModel->EmpFamilyDetailsAdd($empID, $family_data, $storeduserid);
            echo $query;
        } else {
            echo 'No Emp ID';

            return;
        }

    }

    public function GetCenterAddress()
    {
        $empID = $_POST['empID'];

        if (empty($empID)) {
            $data = '';
            echo json_encode($data);
        } else {
            $data = $this->EmployeeMasterModel->GetCenterAddress($empID);
            echo json_encode($data);
        }
    }

    public function EmpContactDetailsAdd()
    {
        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }
        $empID = $this->input->post('empID');
        $empContactDetailID = $this->input->post('empContactDetailID');
        $mobNo1 = $this->input->post('mobNo1');
        $mobNo2 = $this->input->post('mobNo2');
        $residenceNo1 = $this->input->post('residenceNo1');

        $emailID1 = $this->input->post('emailID1');
        $stateID = $this->input->post('stateID');
        $city = $this->input->post('city');
        $currentAddress = $this->input->post('currentAddress');
        $permanentAddress = $this->input->post('permanentAddress');
        $currentPincode = $this->input->post('currentPincode');
        $permanentPincode = $this->input->post('permanentPincode');

        if ($empID) {

            if (empty($empContactDetailID)) {
                $query = $this->EmployeeMasterModel->EmpContactDetailsAdd($empID, $mobNo1, $mobNo2, $residenceNo1, $emailID1, $stateID, $city, $currentAddress, $permanentAddress, $currentPincode, $permanentPincode, $storeduserid);
                echo $query;
            } else {

                $query = $this->EmployeeMasterModel->EmpContactDetailsUpdate($empContactDetailID, $mobNo1, $mobNo2, $residenceNo1, $emailID1, $stateID, $city, $currentAddress, $permanentAddress, $currentPincode, $permanentPincode, $storeduserid);
                echo $query;
            }
        } else {
            echo 'No Emp ID';

            return;
        }

    }

    public function EmpBankDetailsAdd()
    {

        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }
        $empID = $this->input->post('empID');
        $empBankDetailID = $this->input->post('empBankDetailID');
        $bankName = $this->input->post('bankName');
        $bankBranch = $this->input->post('bankBranch');
        $IFSCCode = $this->input->post('IFSCCode');
        $bankAccNo = $this->input->post('bankAccNo');

        if ($empID) {
            if (empty($empBankDetailID)) {
                $query = $this->EmployeeMasterModel->EmpBankDetailsAdd($empID, $bankName, $bankBranch, $IFSCCode, $bankAccNo, $storeduserid);
                echo $query;
            } else {

                $query = $this->EmployeeMasterModel->EmpBankDetailsUpdate($empBankDetailID, $bankName, $bankBranch, $IFSCCode, $bankAccNo, $storeduserid);
                echo $query;
            }

        } else {
            echo 'No Emp ID';

            return;
        }
    }

    public function EmpPFDetailsAdd()
    {

        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }
        $empID = $this->input->post('empID');
        $empPFDetailID = $this->input->post('empPFDetailID');
        $UANNo = $this->input->post('UANNo');
        $PFEnrollmentDate1 = $this->input->post('PFEnrollmentDate');
        $PFEnrollmentDate = date('Y-m-d', strtotime($PFEnrollmentDate1));

        if ($empID) {
            if (empty($empPFDetailID)) {
                $query = $this->EmployeeMasterModel->EmpPFDetailsAdd($empID, $UANNo, $PFEnrollmentDate, $storeduserid);
                echo $query;
            } else {

                $query = $this->EmployeeMasterModel->EmpPFDetailsUpdate($empPFDetailID, $UANNo, $PFEnrollmentDate, $storeduserid);
                echo $query;
            }
        } else {
            echo 'No Emp ID';

            return;
        }

    }

    public function EmpEducationDetailsAdd()
    {

        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }
        $empID = $this->input->post('empID');

        $educationTypeID = $this->input->post('educationTypeID');
        $instituteName = $this->input->post('instituteName');
        $location = $this->input->post('location');

        $education_data = [];

        for ($i = 0; $i < count($educationTypeID); $i++) {
            $education_data[$i] = ['educationTypeID' => $educationTypeID[$i], 'instituteName' => $instituteName[$i], 'location' => $location[$i]];
        }

        if ($empID) {

            $query = $this->EmployeeMasterModel->EmpEducationDetailsAdd($empID, $education_data, $storeduserid);
            echo $query;
        } else {
            echo 'No Emp ID';

            return;
        }

    }

    public function index()
    {
        $this->load->view('upload', ['error' => ' ']);
    }

    public function EmpDocumentsDetailsAdd()
    {

        $empID = $this->input->post('empID');

        if (isset($_SESSION['USER_ID'])) {
            $storeduserid = $_SESSION['USER_ID'];
        } else {
            $storeduserid = 1;
            redirect('/login');
            exit();
        }

        $config['upload_path'] = '/EmpDoc';
        $config['allowed_types'] = 'gif|jpg|png|pdf|doc';
        $config['max_size'] = 5000;
        $config['max_width'] = 1024;
        $config['max_height'] = 768;
        /* Load the upload library */
        $this->load->library('upload', $config);

        /* Load the image library */

        $image_data = [];
        $files = $_FILES;

        $this->load->library('image_lib');
        $image_data = [];
        $files = $_FILES;

        $imgname = $files['userfile']['name'];
        $ext = pathinfo($imgname, PATHINFO_EXTENSION);

        $_FILES['userfile']['name'] = $files['userfile']['name'];
        $_FILES['userfile']['type'] = $files['userfile']['type'];
        $_FILES['userfile']['tmp_name'] = $files['userfile']['tmp_name'];
        $_FILES['userfile']['error'] = $files['userfile']['error'];
        $_FILES['userfile']['size'] = $files['userfile']['size'];

        $this->upload->initialize($this->set_upload_options());

        $upload = $this->upload->do_upload();
        if ($upload === false) {
            continue;
        }
        $data = $this->upload->data();
        $Imagecaption = $this->checkSPCLchar($imgname);

        $docTypeID = $this->input->post('docTypeID');

        if ($empID) {
            $query = $this->EmployeeMasterModel->EmpDocumentsDetailsAdd($empID, $docTypeID, $imgname, $storeduserid);
            echo $query;
        } else {
            echo 'No Emp ID';

            return;
        }

    }

    private function set_upload_options()
    {
        // upload an image options
        $config = [];
        $config['upload_path'] = '/EmpDoc';
        $config['allowed_types'] = 'gif|jpg|png|pdf|doc';
        $config['max_size'] = 5000;
        $config['max_width'] = 1024;
        $config['max_height'] = 768;

        return $config;
    }

    private function checkSPCLchar($string)
    {

        // Clean up multiple dashes or whitespaces
        $string = preg_replace("/[\s-]+/", '-', $string);
        // Convert whitespaces and underscore to dash
        $string = preg_replace('/[-]/', '-', $string);

        return $string;
    }

    public function fetchEmpDetails()
    {
        $empid = $_POST['empID'];

        /*  $data['1']=$this->EmployeeMasterModel->getCenterListView();
          $data['2']=$this->EmployeeMasterModel->getDepartmentListView();
          $data['3']=$this->EmployeeMasterModel->getDesignationListView();
          $data['4']=$this->EmployeeMasterModel->getGradeListView();*/
        $data = $this->EmployeeMasterModel->fetchempdetails($empid);
        echo json_encode($data);
    }

    public function EmpDocDelete()
    {
        $empDocDetailsID = $this->input->post('empDocDetailsID');
        $query = $this->EmployeeMasterModel->EmpDocDelete($empDocDetailsID);
        echo $query;
    }

    public function EmpMasterDelete()
    {
        $empID = $this->input->post('empID');
        $query = $this->EmployeeMasterModel->EmpMasterDelete($empID);
        echo $query;
    }
}
