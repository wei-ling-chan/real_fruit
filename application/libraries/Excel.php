<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * PHPExcel - 常用方法
 *
 * @package     CodeIgniter
 * @subpackage  library
 * @category    library
 * @author      沐奇資訊
 */

require_once APPPATH . '/third_party/PHPExcel/PHPExcel.php';

class Excel extends PHPExcel
{
    protected $CI;

    public $file_name       = 'output_excel';   //檔案名稱
    public $Creator         = 'muki';           //創建人
    public $LastModifiedBy  = 'muki';           //最後修改人
    public $Title           = '輸出報表';       //標題
    public $Subject         = '';               //題目
    public $Description     = '';               //描述
    public $Keywords        = '';               //關鍵字
    public $Category        = '';               //種類
    public $WorkSheet       = '';               //預設選第一張表

    public function __construct(array $config = array())
    {
        parent::__construct();

        // 分配 CodeIgniter 的資源
        $this->CI =& get_instance();

        // 預設控制項
        $default_config = array(
            'file_name' => $this->file_name,
            'Creator' => $this->Creator,
            'LastModifiedBy' => $this->LastModifiedBy,
            'Title' => $this->Title,
            'Subject' => $this->Subject,
            'Description' => $this->Description,
            'Keywords' => $this->Keywords,
            'Category' => $this->Category
        );

        // 合併控制項
        $config = array_merge($default_config,$config);

        // 初始化
        $this->initialize($config);

        // 設定快取
        $cacheMethod = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
        $cacheSettings = array('memoryCacheSize' => '16MB');
        PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
    }


/**
 * 優先初始化
 *
 * @param   array       $config
 * @return  PHPExcel
 */

    public function initialize($config = array())
    {
        foreach ($config as $key => $val) {
            if (isset($this->$key)) {
                $method = 'set'.$key;

                if (method_exists($this->getProperties(), $method)) {
                    $this->getProperties()->$method($val);
                } else {
                    $this->$key = $val;
                }
            }
        }

        return $this;
    }

// --------------------------------------------------------------------

/**
 * 設定當前工作表
 *
 * @param   int     $sheet      目前所選定的excel工作表
 * @param   String  $title      欄位標題
 * @return  object
 */

    public function setWorkSheet($sheet=0, $title = 'Worksheet')
    {
        $this->setActiveSheetIndex($sheet);
        $this->WorkSheet = $this->getActiveSheet();
        $this->WorkSheet->setTitle($title);

        return $this->WorkSheet;
    }

// --------------------------------------------------------------------

/**
 * 設定欄位標頭
 *
 * @param   array  $column_label_array      欄位標題
 */

    public function setSheetColumnHeader($column_label_array = array(),$start_rowumn = 1)
    {
        // 定義欄位編號
        $chr_idx1 = 65;         //小於26使用
        $chr_idx2 = 65;         //大於26使用
        $chr_idx3 = 65;         //大於26使用

        foreach($column_label_array as $column) {
            // 處理每個欄位標題該坐落在哪個位置上
            if($chr_idx1 <= 90) {
                $column_val = chr($chr_idx1++);
            } else {
                if($chr_idx3 == 91) {
                    $chr_idx2++;
                    $chr_idx3 = 65;
                }
                $column_val = chr($chr_idx2) . chr($chr_idx3++);
            }

            if($column['width'] == 'auto') {
                $wordLength = mb_strlen($column['topic']);
                $this->WorkSheet->getColumnDimension($column_val)->setWidth($wordLength * 2.2 + 2);
            } else {
                $this->WorkSheet->getColumnDimension($column_val)->setWidth($column['width']);
            }
            $this->WorkSheet->setCellValue($column_val.$start_rowumn, $column['topic']);
        }
    }

// --------------------------------------------------------------------

/**
 * 設定欄位內容
 *
 * @param   array  $column_content_array      欄位內容
 * @param   int    $start_rowumn              開始列數
 */

    public function setSheetColumnBody($column_content_array = array(),$start_rowumn = 2)
    {
        foreach($column_content_array as $key => $field) {
            // 定義欄位編號
            $chr_idx1 = 65;         //小於26使用
            $chr_idx2 = 65;         //大於26使用
            $chr_idx3 = 65;         //大於26使用

            foreach ($field as $value) {
                // 處理每個欄位標題該坐落在哪個位置上
                if($chr_idx1 <= 90) {
                    $column_val = chr($chr_idx1++);
                } else {
                    if($chr_idx3 == 91) {
                        $chr_idx2++;
                        $chr_idx3 = 65;
                    }
                    $column_val = chr($chr_idx2) . chr($chr_idx3++);
                }

                // 數字以數字格式，反之以文字格式
                if(is_numeric($value)) {
                    $data_type = PHPExcel_Cell_DataType::TYPE_NUMERIC;
                } else {
                     $data_type = PHPExcel_Cell_DataType::TYPE_STRING;
                }

                $this->WorkSheet->getCell($column_val.$start_rowumn)->setValueExplicit($value);
            }
            $start_rowumn++;
        }
    }

// --------------------------------------------------------------------

/**
 * 設定圖片
 *
 * @param   array   $config
 *                      以下定義可用參數
 *                      => Name: 圖片名稱
 *                      => Description: 圖片描述
 *                      => Path: 圖片檔案路徑，支援JPG及PNG格式
 *                      => Coordinates: 圖片放置的儲存格位置
 *                      => Width: 圖片寬
 *                      => Height: 圖片高
 *                      => OffsetX: X偏移量
 *                      => Rotation: 旋轉角度
 *                      => Visible: 顯示圖片
 *                      => Direction: 設定方向
 *
 */

    public function setDrawing($config = array())
    {
        $drawing = new PHPExcel_Worksheet_Drawing();

        foreach ($config as $key => $val) {
            $method = 'set'.$key;

            if (method_exists($drawing, $method)) {
                $drawing->$method($val);
            } else if(method_exists($drawing->getShadow(), $method)) {
                $drawing->getShadow()->$method($val);
            }
        }

        $drawing->setWorksheet($this->WorkSheet);
    }

// --------------------------------------------------------------------

/**
 * 建立檔案
 *
 * @param   String  $files_type         檔案類型
 * @param   String  $download_method    下載方式(download: 直接下載、save_as: 另存新檔)
 * @param   String  $tmp_files_name     暫存檔名($download_method = save_as時才使用)
 * @return  mixed
 */

    public function create_file($files_type='xls', $download_method='download', $tmp_files_name='')
    {
        // 定義各種檔案類型
        switch ($files_type) {
            case 'xlsx':
                $save_type = 'Excel2007';
                $content_type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
                $extension = ".xlsx";
                break;

            default:
                $save_type = 'Excel5';
                $content_type = 'application/vnd.ms-excel';
                $extension = ".xls";
                break;
        }

        $objWriter = PHPExcel_IOFactory::createWriter($this, $save_type);

        if($download_method == 'download') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment;filename="' . $this->file_name . $extension);
            header('Cache-Control: max-age=0');
            $objWriter->save("php://output");
            exit;
        } else {
            // 載入檔案輔助函式
            $this->CI->load->helper('file');

            // 定義儲存位置
            $save_path = dirname(dirname(__DIR__)).'/tmp';

            // 判斷資料夾是否存在，不存在就建立
            muki_produced_dir($save_path);

            // 下載檔案
            $tmp_files_name.= $extension;
            $objWriter->save("{$save_path}/{$tmp_files_name}");
        }
    }

// --------------------------------------------------------------------

/**
 * 讀取檔案
 *
 * @param   String  $file           讀取的檔案
 * @param   array   $start_rowumn   開始行數
 * @param   array   $field_name     替換鍵值的欄位名稱
 * @param   array   $escape         要跳脫的工作表(輸入代號)
 * @return  array
 */

    public function read_file($file,$start_rowumn = 2,$field_name = array(),$escape = array())
    {
        // 讀取檔案
        $objPHPExcel = PHPExcel_IOFactory::load($file);

        // 定義陣列
        $excel_data = array();             // 紀錄讀取進來的excel資料
        $return_data = array();            // 紀錄回傳資料

        // 取得工作表數量
        $sheetCount = $objPHPExcel->getSheetCount();

        for($sheetIndex = 0; $sheetIndex < $sheetCount; $sheetIndex++) {
            if(in_array($sheetIndex, $escape)) continue;

            $objPHPExcel->setActiveSheetIndex($sheetIndex);
            $sheet = $objPHPExcel->getActiveSheet();

            // 將全部資料轉成陣列
            $cell_collection = $sheet->toArray();

            // 整理資料
            foreach($cell_collection as $row => $cell_data) {
                // 從開始行數來放資料
                if(($row+1) >= $start_rowumn) {
                    $excel_data[] = $cell_data;
                }
            }
        }
        // 有定義欄位名稱的話就進行欄位名稱的組合
        if($field_name) {
            foreach ($excel_data as $row => $row_value) {
                foreach ($row_value as $field_key => $field_value){
                    if (isset($field_name[$field_key])){
                        $return_data[$row][$field_name[$field_key]] = $field_value;
                    }
                }
            }
        } else{
            $return_data= $excel_data;
        }

        return $return_data;
    }

// --------------------------------------------------------------------

}