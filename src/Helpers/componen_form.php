<?php
if (!function_exists('form_label')) {
    function form_label($text = null, $attributes = [])
    {
        $text = ucwords(str_replace('_', ' ', $text));

        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= ' ' . $key . '="' . e($value) . '"';
        }

        return '<label>' . e($text) . '</label>';
    }
}

/*use function
{!! form_input('name','null', array_merge(['class' => 'form-control','placeholder'=>'name'])) !!}
*/
if (!function_exists('form_input')) {
    function form_input($name, $value = null, $attributes = []) {
        $errorClass = session('errors') && session('errors')->has($name) ? 'parsley-error is-invalid' : '';
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' form-control ' . $errorClass);
        $attributes['name'] = $name;
        $attributes['id'] = $attributes['id'] ?? $name;
        $attributes['value'] = old($name, $value);
        $attributes['type'] = $attributes['type'] ?? 'text';

        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        $input = "<input {$attrString}/>";

        if (session('errors') && session('errors')->has($name)) {
            $input .= '<ul class="parsley-errors-list filled"><li class="parsley-required">' . session('errors')->first($name) . '</li></ul>';
        }

        return $input;
    }
}

if (!function_exists('form_textarea')) {
    function form_textarea($name, $value = null, $attributes = []) {
        $errorClass = session('errors') && session('errors')->has($name) ? 'parsley-error is-invalid' : '';
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' form-control ' . $errorClass);
        $attributes['name'] = $name;
        $attributes['id'] = $attributes['id'] ?? $name;
        $attributes['value'] = old($name, $value);
        $attributes['rows'] = $attributes['rows'] ?? 5;

        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        $input = "<textarea {$attrString}></textarea>";

        if (session('errors') && session('errors')->has($name)) {
            $input .= '<ul class="parsley-errors-list filled"><li class="parsley-required">' . session('errors')->first($name) . '</li></ul>';
        }

        return $input;
    }
}

if (!function_exists('form_password')) {
    function form_password($name, $value = null, $attributes = []) {
        $errorClass = session('errors') && session('errors')->has($name) ? 'parsley-error is-invalid' : '';
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' form-control ' . $errorClass);
        $attributes['name'] = $name;
        $attributes['id'] = $attributes['id'] ?? $name;
        $attributes['value'] = old($name, $value);
        $attributes['type'] = 'password';

        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        $input = "<input {$attrString}/>";

        if (session('errors') && session('errors')->has($name)) {
            $input .= '<ul class="parsley-errors-list filled"><li class="parsley-required">' . session('errors')->first($name) . '</li></ul>';
        }

        return $input;
    }
}

if (!function_exists('form_email')) {
    function form_email($name, $value = null, $attributes = []) {
        $errorClass = session('errors') && session('errors')->has($name) ? 'parsley-error is-invalid' : '';
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' form-control ' . $errorClass);
        $attributes['name'] = $name;
        $attributes['id'] = $attributes['id'] ?? $name;
        $attributes['value'] = old($name, $value);
        $attributes['type'] = 'email';

        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        $input = "<input {$attrString}/>";

        if (session('errors') && session('errors')->has($name)) {
            $input .= '<ul class="parsley-errors-list filled"><li class="parsley-required">' . session('errors')->first($name) . '</li></ul>';
        }

        return $input;
    }
}

if (!function_exists('form_file')) {
    function form_file($name, $value = null, $attributes = []) {
        $errorClass = session('errors') && session('errors')->has($name) ? 'parsley-error is-invalid' : '';
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' form-control filestyle ' . $errorClass);
        $attributes['name'] = $name;
        $attributes['id'] = $attributes['id'] ?? $name;
        $attributes['value'] = old($name, $value);
        $attributes['type'] = "file";
        $attributes['data-buttonname']=$attributes['data-buttonname']??"btn-white";
        $attributes['data-buttontext']=$attributes['data-buttontext']??"Select file"; 
        $attributes['data-size']=$attributes['data-size']??""; //sm
        $attributes['data-iconname']=$attributes['data-iconname']??"";//fa fa-cloud-upload
        $attributes['data-disabled']=$attributes['data-disabled']??"";//true/flase
        $attributes['data-buttonbefore']=$attributes['data-buttonbefore']??"true";
        $attributes['data-placeholder']=$attributes['data-placeholder']??"";

        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        $input = "<input {$attrString}/>";

        if (session('errors') && session('errors')->has($name)) {
            $input .= '<ul class="parsley-errors-list filled"><li class="parsley-required">' . session('errors')->first($name) . '</li></ul>';
        }

        return $input;
    }
}

if (!function_exists('form_datepicker')) {
    function form_datepicker($name, $value = null, $attributes = []) {

        // Error indication
        $errorClass = session('errors') && session('errors')->has($name)
            ? 'parsley-error is-invalid'
            : '';

        // Default input class
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' form-control ' . $errorClass);

        // Default attributes
        $attributes['name']  = $name;
        $attributes['id']    = $attributes['id'] ?? $name;
        $attributes['type']  = 'text';
        $attributes['placeholder'] = $attributes['placeholder'] ?? 'mm/dd/yyyy';
        $attributes['value'] = old($name, $value);

        // Convert to HTML attribute string
        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        // Build HTML structure
        $html  = '<div class="input-group">';
        $html .= "<input {$attrString} />";
        $html .= '<span class="input-group-addon bg-custom b-0 text-white">
                    <i class="icon-calender"></i>
                  </span>';
        $html .= '</div>';

        // Show validation error message
        if (session('errors') && session('errors')->has($name)) {
            $html .= '<ul class="parsley-errors-list filled">
                        <li class="parsley-required">' . session('errors')->first($name) . '</li>
                      </ul>';
        }

        return $html;
    }
}


if (!function_exists('form_timepicker')) {
    function form_timepicker($name, $value = null, $attributes = []) {

        // Error Handling
        $errorClass = session('errors') && session('errors')->has($name)
                    ? 'parsley-error is-invalid'
                    : '';

        // Default Class
        $attributes['class'] = trim(($attributes['class'] ?? '') . " form-control $errorClass");

        // Default Atribut
        $attributes['name']  = $name;
        $attributes['id']    = $attributes['id'] ?? $name;
        $attributes['value'] = old($name, $value);
        $attributes['type']  = "text";

        // Convert atribut ke string
        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        // Build HTML komponen
        $html  = '<div class="input-group m-b-15">';
        $html .= '   <div class="bootstrap-timepicker">';
        $html .= "       <input $attrString />";
        $html .= '   </div>';
        $html .= '   <span class="input-group-addon bg-custom b-0 text-white">';
        $html .= '       <i class="glyphicon glyphicon-time"></i>';
        $html .= '   </span>';
        $html .= '</div>';

        // Error message
        if (session('errors') && session('errors')->has($name)) {
            $html .= '<ul class="parsley-errors-list filled">
                        <li class="parsley-required">'
                        . session('errors')->first($name) .
                      '</li></ul>';
        }

        return $html;
    }
}

if (!function_exists('form_daterange')) {
    function form_daterange($name, $value = null, $attributes = []) {

        // Error class
        $errorClass = session('errors') && session('errors')->has($name)
            ? 'parsley-error is-invalid'
            : '';

        // Default class
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' form-control input-daterange-datepicker ' . $errorClass);

        // Atribut standar
        $attributes['name']  = $name;
        $attributes['id']    = $attributes['id'] ?? $name;
        $attributes['type']  = 'text';
        $attributes['value'] = old($name, $value);

        // Convert atribut ke string
        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        // Build HTML
        $input = "<input {$attrString}/>";

        // Tambah error message jika ada
        if (session('errors') && session('errors')->has($name)) {
            $input .= '<ul class="parsley-errors-list filled">
                        <li class="parsley-required">' . session('errors')->first($name) . '</li>
                       </ul>';
        }

        return $input;
    }
}


/*use function button
{!! form_button('add',[
    "type"=>"button",
    "class"=>"btn btn-icon waves-effect waves-light btn-primary openModalBtn",
     "data-url"=>route('permissions.create'),
     "data-title"=>"FORM permissions",
     "data-action"=>"add",
     "icon"=>"fa fa-plus"
]) !!}
*/
if (!function_exists('form_button')) {
    function form_button($text, $attributes = [])
    {
        $attributes['type'] = $attributes['type'] ?? 'submit';
        $attributes['class'] = trim(($attributes['class'] ?? '') . ' btn');

        $icon = '';
        if (isset($attributes['icon'])) {
            $Position = $attributes['icon_position'] ?? 'left';
            $Class = $attributes['icon'] . (isset($attributes['icon_class']) ? ' ' . $attributes['icon_class'] : '');
            $icon = '<i class="' . e($Class) . '"></i> ';
            unset($attributes['icon'], $attributes['icon_position'], $attributes['icon_class']);
        }

        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        // Position the icon
        $content = $icon
            ? ($Position === 'left'
                ? $icon . ' ' . e($text)
                : e($text) . ' ' . $icon)
            : e($text);

        return "<button {$attrString}>{$content}</button>";
    }
}

/*use
echo form_open(url('permissions/update/' . $permissions->id), 'POST', [
    'id' => 'form-permissions',
    'data-parsley-validate' => '',
    'novalidate' => true,
]);

// Input form kamu di sini...

echo form_close();
*/
if (!function_exists('form_open')) {
    function form_open($action, $method = 'POST', $attributes = []) {
        $method = strtoupper($method);
        $spoofedMethod = '';

        // Jika bukan GET atau POST, tambahkan spoofing method
        if (!in_array($method, ['GET', 'POST'])) {
            $spoofedMethod = '<input type="hidden" name="_method" value="' . e($method) . '">';
            $method = 'POST';
        }

        $attributes['method'] = $method;
        $attributes['action'] = $action;

        // Tambahkan CSRF jika method POST
        $csrf = ($method === 'POST') ? csrf_field() : '';

        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= $key . '="' . e($val) . '" ';
        }

        return "<form {$attrString}>" . $csrf . $spoofedMethod;
    }


}
if (!function_exists('form_close')) {
    function form_close()
    {
        return '</form>';
    }
}

if (!function_exists('form_select')) {
    function form_select($name, $options = [], $selected = null, $attributes = [])
    {
        $attrString = '';
        foreach ($attributes as $key => $value) {
            $attrString .= $key . '="' . htmlspecialchars($value) . '" ';
        }

        $html = '<select name="' . htmlspecialchars($name) . '" ' . $attrString . '>';

        // Placeholder (jika ada)
        if (isset($attributes['placeholder'])) {
            $html .= '<option value="">' . htmlspecialchars($attributes['placeholder']) . '</option>';
        }

        foreach ($options as $value => $label) {
            $isSelected = ($value == $selected) ? 'selected' : '';
            $html .= '<option value="' . htmlspecialchars($value) . '" ' . $isSelected . '>' . htmlspecialchars($label) . '</option>';
        }

        $html .= '</select>';

        return $html;
    }

}

if (!function_exists('form_link')) {
    function form_link($route, $text, $attributes = [],$routeParameters = [])
    {
        // Default options
        $defaults = [
            'icon' => null,
            'icon_position' => 'left', // 'left' or 'right'
            'icon_class' => '', // additional icon classes
        ];
        // Extract icon-related options
        $icon = $attributes['icon'] ?? null;
        $iconPosition = $attributes['icon_position'] ?? 'left';
        $iconClass = $attributes['icon_class'] ?? '';
        // Remove special attributes from the main attributes array
        unset($attributes['icon'], $attributes['icon_position'], $attributes['icon_class']);

        // Generate URL
        $url = is_string($route) && (str_starts_with($route, 'http://') || str_starts_with($route, 'https://'))
            ? $route
            : (is_array($route)
                ? route($route[0], array_slice($route, 1))
                : route($route, $routeParameters));

        // Build attributes string
        $attrString = '';
        foreach ($attributes as $key => $val) {
            $attrString .= ' ' . $key . '="' . e($val) . '"';
        }

        // Build icon HTML if provided
        $iconHtml = $icon ? '<i class="' . e($icon) . ' ' . e($iconClass) . '"></i>' : '';

        // Position the icon
        $content = $icon
            ? ($iconPosition === 'left'
                ? $iconHtml . ' ' . e($text)
                : e($text) . ' ' . $iconHtml)
            : e($text);

        return "<a href=\"{$url}\"{$attrString}>{$content}</a>";
    }
}

//
//if (!function_exists('form_input')) {
//    function form_input($name, $value = null, $attributes = [])
//    {
//        $attrs = '';
//        foreach ($attributes as $key => $val) {
//            $attrs .= ' ' . $key . '="' . htmlspecialchars($val) . '"';
//        }
//
//        return '<input type="text" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '"' . $attrs . '>';
//    }
//}

//SELECT
//    menus.id as menu_id,
//    menus.title as menu_name,
//    permissions.id as permission_id,
//    permissions.name as permission_name
//FROM menus
//LEFT JOIN permissions
//    ON permissions.name LIKE CONCAT('%',menus.permission_name, '%')
//-- WHERE menus.permission_name IS NOT NULL
//-- ORDER BY menus.id;
//
//SELECT
//    menus.id AS menu_id,
//    menus.title AS menu_name,
//    permissions.id AS permission_id,
//    permissions.name AS permission_name
//FROM
//    menus
//JOIN
//    permissions
//    ON permissions.name LIKE CONCAT('%',SUBSTRING_INDEX(menus.permission_name, '.', 1), '%');

