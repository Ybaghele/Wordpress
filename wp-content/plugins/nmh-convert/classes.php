<?php
/**
 * OneVote_Election_Table class that will display our custom table
 * records in nice table
 */
class NMH_Convert_CSV {
    public function __construct() {
        
    }
    function render_convert_csv_to_txt() {
        if (isset($_FILES['data_file']) && $_FILES['data_file']['error'] == 0) {
            $file = $_FILES['data_file'];
            $upload_dir = wp_upload_dir();
            $target_dir = $upload_dir['basedir'] . '/nmhdata/';
            
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $target_file = $target_dir . basename($file['name']);
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // Read CSV file
                $thisFile = fopen($target_file, "r");
                $count = 0;
                $thisFileContent = "";
                $account_number = 0;
                
                while (($thisFileLine = fgets($thisFile, 1024)) !== FALSE) {
                    if( $count > 0 ) {
                        $lineContents = str_getcsv($thisFileLine, ',', '"');
                        $acctNum = $lineContents[0];
                        $acctNumArr = explode('-', trim($acctNum));

                        if ($lineContents[0] == 'Account Number:') {
                            $account_number = sprintf('%010d',str_replace("-","",trim($lineContents[1])));
                        }

                        if (count($acctNumArr) == 2 && is_numeric(trim($acctNumArr[0])) && is_numeric(trim($acctNumArr[1]))) {
                            $name = trim($lineContents[2]);
                            $masterNum = sprintf('%010d', trim($lineContents[3]));
                            $dateLast = trim($lineContents[4]);
                            $payDate = trim($lineContents[5]);
                            $paidUs = trim($lineContents[6]);
                            $paidYou = trim($lineContents[7]);
                            $thisAccountNumber = trim($acctNum); //trim($acctNum);
                            $thisPatientMiddleName = '';
                            
                            $splitname = explode(',',$name);
                            if(count($splitname) == 2) {
                                $name = array(trim(str_replace('"', '', $splitname[0])), trim(str_replace('"', '', $splitname[1])));
                            }
                            $thisPatientLastName = trim($name[0]);
                            $firstName = explode(' ',trim($name[1]));
                            if(count($firstName) > 1) {
                                $thisPatientMiddleName = array_values(array_slice($firstName, -1))[0];
                                $firstName = array_slice($firstName, 0, -1);
                                $thisPatientFirstName = implode(" ", $firstName);
                            }
                            else {
                                $thisPatientFirstName = implode(" ", $firstName);
                            }

                            $thisAmount = number_format(trim($paidUs), 2, '.', '');
                            if(strlen($thisAmount)) {
                                if($thisAmount < 0) {
                                    $thisAmountSign = 'R';
                                    $thisAmount = abs($thisAmount);
                                } else {
                                    $thisAmountSign = 'P';
                                }
                                $thisAmountPayYou = ($paidYou) ? number_format(trim($paidYou), 2, '.', '') : 0.00;
                                $thisTransactionDate = date("mdY", strtotime($payDate));
                                $thisAdmitDate = date("mdY", strtotime($dateLast));
                                
                                $thisFileContent .= (!empty($masterNum) ? $masterNum. '|' : '|');
                                $thisFileContent .= (!empty($account_number) ? $account_number. '|' : '|');
                                $thisFileContent .= (!empty($thisAccountNumber) ? $thisAccountNumber. '|': '|');
                                $thisFileContent .= (!empty($thisPatientLastName) ? $thisPatientLastName . '|': '|');
                                $thisFileContent .= (!empty($thisPatientFirstName) ? $thisPatientFirstName . '|': '|');
                                $thisFileContent .= (!empty($thisPatientMiddleName) ? $thisPatientMiddleName . '|' : '|');
                                $thisFileContent .= date("Ymd", strtotime($payDate)). '|';
                                $thisFileContent .= (!empty($thisAmountSign) ? $thisAmountSign. '|' : '|');
                                $thisFileContent .= (!empty($paidUs) ? $paidUs . '|': '|');
                                $thisFileContent .= 'med_tidal_paragon_rcm_169421';
                                $thisFileContent .=  chr(13) . chr(10); 
                            }
                        }
                    }
                    $count++;
                }
                // echo "<pre>";
                // print_r($thisFileContent);
                // exit;
                fclose($thisFile);
                
                $filename = "Transactions_".date('Ymd_hi').'.txt';
                $thisFile = fopen($target_dir.$filename, 'w');
                fwrite($thisFile, $thisFileContent);
                fclose($thisFile);  
                $_SESSION['csv_to_text']['status'] = 0;
                $_SESSION['csv_to_text']['message'] = $upload_dir['baseurl'] . '/nmhdata/' . basename($filename);
            }
        } else {
            $_SESSION['csv_to_text']['status'] = 1;
            $_SESSION['csv_to_text']['message'] = 'File upload failed';
        }
        return;
    }
}
?>