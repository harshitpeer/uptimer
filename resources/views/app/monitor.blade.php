<x-layouts.app :title="$monitor->name" page="monitors" :data="$data" :source="'app/monitors/'.$monitor->public_id" :scripts="['monitor']">
        <div id="monitorRoot"></div>
</x-layouts.app>
