////////////////////////////////////////////////////////////
//////////////////////// Set-up ////////////////////////////
////////////////////////////////////////////////////////////

var screenWidth = window.innerWidth;

var margin = {left: 20, top: 20, right: 20, bottom: 20},
    width = Math.min(screenWidth, 300) - margin.left - margin.right,
    height = Math.min(screenWidth, 300) - margin.top - margin.bottom;

var svg = d3.select("#chart").append("svg")
    .attr("width", (width + margin.left + margin.right))
    .attr("height", (height + margin.top + margin.bottom))
    .append("g").attr("class", "wrapper")
    .attr("transform", "translate(" + (width / 2 + margin.left) + "," + (height / 2 + margin.top) + ")");

////////////////////////////////////////////////////////////
//////////////////// Scales & Data /////////////////////////
////////////////////////////////////////////////////////////

//The start date number and end date number of the months in a year
var monthData = [
    {month: "Janvier", 	startDateID: 0, 	endDateID: 30},
    {month: "Février", startDateID: 31, 	endDateID: 58},
    {month: "Mars", 	startDateID: 59, 	endDateID: 89},
    {month: "Avril", 	startDateID: 90, 	endDateID: 119},
    {month: "Mai", 		startDateID: 120, 	endDateID: 150},
    {month: "Juin", 	startDateID: 151, 	endDateID: 180},
    {month: "Juillet", 	startDateID: 181, 	endDateID: 211},
    {month: "Août", 	startDateID: 212, 	endDateID: 242},
    {month: "Septembre",startDateID: 243, 	endDateID: 272},
    {month: "Octobre", 	startDateID: 273, 	endDateID: 303},
    {month: "Novembre", startDateID: 306, 	endDateID: 333},
    {month: "Decembre",	startDateID: 334, 	endDateID: 364}
];

//Create a color scale
var colorScale = d3.scale.linear()
    .domain([1,3.5,6])
    .range(["#2c7bb6", "#ffffbf", "#d7191c"])
    .interpolate(d3.interpolateHcl);


//Creates a function that makes SVG paths in the shape of arcs with the specified inner and outer radius
var arc = d3.svg.arc()
    .innerRadius(width*0.9/2)
    .outerRadius(width*0.9/2 + 30);

//Creates function that will turn the month data into start and end angles
var pie = d3.layout.pie()
    .value(function(d) { return d.endDateID - d.startDateID; })
    .padAngle(.01)
    .sort(null);

////////////////////////////////////////////////////////////
//////////////////// Create the Slices /////////////////////
////////////////////////////////////////////////////////////

//Draw the arcs themselves
svg.selectAll(".monthArc")
    .data(pie(monthData))
    .enter().append("path")
    .attr("class", "monthArc")
    .attr("id", function(d,i) { return "monthArc_"+i; })
    .attr("d", arc)
    .style("fill", function(d,i) {
        if(i === 7) return "#CCCCCC"; //Other
        else return colorScale(i);
    })
    .each(function(d,i) {
        //Search pattern for everything between the start and the first capital L
        var firstArcSection = /(^.+?)L/;

        //Grab everything up to the first Line statement
        var newArc = firstArcSection.exec( d3.select(this).attr("d") )[1];
        //Replace all the comma's so that IE can handle it
        newArc = newArc.replace(/,/g , " ");

        //If the end angle lies beyond a quarter of a circle (90 degrees or pi/2)
        //flip the end and start position
        if (d.endAngle > 90 * Math.PI/180) {
            var startLoc 	= /M(.*?)A/,		//Everything between the first capital M and first capital A
                middleLoc 	= /A(.*?)0 0 1/,	//Everything between the first capital A and 0 0 1
                endLoc 		= /0 0 1 (.*?)$/;	//Everything between the first 0 0 1 and the end of the string (denoted by $)
            //Flip the direction of the arc by switching the start en end point (and sweep flag)
            //of those elements that are below the horizontal line
            var newStart = endLoc.exec( newArc )[1];
            var newEnd = startLoc.exec( newArc )[1];
            var middleSec = middleLoc.exec( newArc )[1];

            //Build up the new arc notation, set the sweep-flag to 0
            newArc = "M" + newStart + "A" + middleSec + "0 0 0 " + newEnd;
        }//if

        //Create a new invisible arc that the text can flow along
        svg.append("path")
            .attr("class", "hiddenDonutArcs")
            .attr("id", "donutArc"+i)
            .attr("d", newArc)
            .style("fill", "none");
    });

//Append the month names within the arcs
svg.selectAll(".monthText")
    .data(monthData)
    .enter().append("text")
    .attr("class", "monthText")
    .attr("x", 5) //Move the text from the start angle of the arc
    .attr("dy", 18) //Move the text down
    .append("textPath")
    .attr("xlink:href",function(d,i){return "#monthArc_"+i;})
    .text(function(d){return d.month;})
    .style("text-anchor","inherit");
