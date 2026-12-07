<?php
if (!empty($chat_user)) {    
    echo "<ul class='list-group' id='contact-list'>";
    foreach ($chat_user as $user_key => $user_value) {
        ?>
      
        <li class="list-group-item" data-user-type="<?php echo ($user_value->student_id == "") ? 'Staff' : 'Student'; ?>" data-user-id="<?php echo ($user_value->student_id == "") ? $user_value->staff_id : $user_value->student_id; ?>">

 <!-- <li class="list-group-item" data-user-type="<?php echo $user_type; ?>" data-user-id="<?php echo $user_id; ?>"> -->




            <div class="col-xs-2 col-sm-1">
                <?php
                if ($user_value->image == "") {
                    $img = $this->media_storage->getImageURL("uploads/staff_images/no_image.png");
                } else {
                    $img = ($user_value->student_id == "") ? $this->media_storage->getImageURL("uploads/staff_images/" . $user_value->image) : $this->media_storage->getImageURL($user_value->image);
                }
                ?>

                <img src="<?php echo $img; ?>" alt="Glenda Patterson" class="img-responsive">
            </div>
            <div class="col-xs-10 col-sm-9">
                <span class="name"> <?php
              
                    if ($user_value->student_id != "") {
                        echo html_escape($this->customlib->getFullName($user_value->first_name,$user_value->middle_name,$user_value->last_name,$sch_setting->middlename,$sch_setting->lastname));
                    } else {
                       echo html_escape(($user_value->surname == "")? $user_value->name : $user_value->name." ".$user_value->surname); 
                    }
                    ?>
                        
                    </span>
                <br>
                <span>
                    <?php
                    if ($user_value->student_id != "") {
                        $details = array();
                        $details[] = $this->lang->line('student');
                        if (!empty($user_value->class_name)) {
                            $cls = $user_value->class_name;
                            if (!empty($user_value->section_name)) {
                                $cls .= " (" . $user_value->section_name . ")";
                            }
                            $details[] = $cls;
                        }
                        if (!empty($user_value->admission_no)) {
                            $details[] = $this->lang->line('admission_no') . ": " . $user_value->admission_no;
                        }
                        echo "(" . html_escape(implode(" | ", $details)) . ")";
                    } else {
                        $details = array();
                        $details[] = !empty($user_value->role_name) ? $user_value->role_name : $this->lang->line('staff');
                        if (!empty($user_value->employee_id)) {
                            $details[] = $this->lang->line('staff_id') . ": " . $user_value->employee_id;
                        }
                        echo "(" . html_escape(implode(" | ", $details)) . ")";
                    }
                    ?>
                </span>
            </div>
            <div class="clearfix"></div>
        </li>
        <?php
    }
    echo "</ul>";
}
?>